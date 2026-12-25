<?php

namespace App\Domain\Keamanan;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Laporan\UnduhData;
use App\Domain\Layanan\FormLayanan;
use App\Domain\Master\Notifikasi;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KelolaCctv
{
    public function form(Request $request): View
    {
        return view('layanan.cctv', ['pegawai' => $request->user()?->loadMissing('pegawai.unitKerja')->pegawai]);
    }

    public function kirim(FormLayanan $request): RedirectResponse
    {
        $data = $request->safe()->except(['surat', 'setuju']);
        foreach (['mulai', 'selesai'] as $kolom) {
            $data[$kolom] = Carbon::parse($data[$kolom], 'Asia/Makassar')->utc();
        }
        $data['no_wa'] = app(TautanWhatsapp::class)->normalisasi($data['no_wa']);
        $data['surat_path'] = $request->hasFile('surat') ? unggah($request->file('surat'), 'cctv') : null;
        $item = DB::transaction(function () use ($data): AksesCctv {
            $item = AksesCctv::create($data + ['kode' => nomor('cctv'), 'status' => StatusCctv::Diajukan->value]);
            foreach (User::role('ketua_tim')->where('aktif', true)->get() as $ketua) {
                $catatan = Notifikasi::create([
                    'kanal' => 'email', 'tujuan' => $ketua->email, 'status' => 'menunggu',
                    'isi' => 'Pengajuan akses CCTV '.$item->kode.' menunggu konfirmasi Anda sebagai penanggung jawab.',
                    'terkait_type' => AksesCctv::class, 'terkait_id' => $item->id,
                ]);
                $ketua->notify(new PeringatanCctv($catatan));
            }

            return $item;
        });

        return to_route('cctv.form')->with('terkirim', $item->kode);
    }

    public function formCek(): View
    {
        return view('layanan.cek-cctv');
    }

    /** Kode dan nomor WhatsApp harus cocok. Nama pemohon tidak ditampilkan. */
    public function cek(Request $request): RedirectResponse
    {
        $data = $request->validate(['kode' => 'required|string|max:60', 'no_wa' => 'required|string|max:20']);
        $item = AksesCctv::where('kode', strtoupper(trim($data['kode'])))->first();
        if (! $item || $item->no_wa !== app(TautanWhatsapp::class)->normalisasi($data['no_wa'])) {
            throw ValidationException::withMessages(['kode' => 'Kode atau nomor WhatsApp tidak cocok dengan pengajuan mana pun.']);
        }

        return to_route('cctv.cek')->with('hasil', [
            'kode' => $item->kode, 'status' => $item->status, 'label' => $item->keadaan()->label(),
            'lokasi' => $item->lokasi, 'titik' => $item->titik, 'rentang' => $item->rentang(), 'catatan' => $item->catatan_keputusan,
        ]);
    }

    public function index(Request $request): View|BinaryFileResponse
    {
        $request->validate(['q' => 'nullable|string|max:100']);
        $user = $request->user();
        $semua = $user->can('setujui cctv');
        // Petugas keamanan hanya menerima pengajuan yang sudah dikonfirmasi ketua tim.
        $terlihat = $semua ? StatusCctv::cases() : [StatusCctv::Disetujui, StatusCctv::Diserahkan];
        $status = $request->enum('status', StatusCctv::class);
        $daftar = AksesCctv::with(['pemutus:id,name', 'penyerah:id,name'])->whereIn('status', $terlihat)
            ->when($status, fn (Builder $q): Builder => $q->where('status', $status))
            ->when($request->filled('q'), function (Builder $q) use ($request): void {
                $cari = '%'.$request->input('q').'%';
                $q->where(fn (Builder $q): Builder => $q->whereLike('kode', $cari)->orWhereLike('nama', $cari)->orWhereLike('instansi', $cari)->orWhereLike('titik', $cari));
            })->latest('id');
        if ($request->query('format') === 'xlsx') {
            return UnduhData::xlsx('akses-cctv', ['Kode', 'Diajukan (WITA)', 'Pemohon', 'Unit atau instansi', 'WhatsApp', 'Lokasi', 'Titik kamera', 'Rentang waktu', 'Bentuk akses', 'Keperluan', 'Status', 'Diputuskan oleh', 'Diputuskan (WITA)', 'Catatan keputusan', 'Diserahkan oleh', 'Diserahkan (WITA)', 'Catatan penyerahan'],
                $daftar->limit(UnduhData::BATAS + 1)->get(), fn (AksesCctv $a): array => [
                    $a->kode, UnduhData::waktu($a->created_at), $a->nama, $a->instansi, $a->no_wa, $a->lokasi, $a->titik, $a->rentang(), AksesCctv::BENTUK[$a->bentuk], $a->keperluan,
                    $a->keadaan()->label(), $a->pemutus?->name, UnduhData::waktu($a->diputuskan_pada), $a->catatan_keputusan, $a->penyerah?->name, UnduhData::waktu($a->diserahkan_pada), $a->catatan_serah,
                ]);
        }

        return view('layanan.panel-cctv', [
            'daftar' => $daftar->paginate(20)->withQueryString(), 'status' => $status, 'terlihat' => $terlihat,
            'memutuskan' => $user->hasRole('ketua_tim'), 'menyerahkan' => $user->can('kelola cctv'),
            'tanpaKetua' => $semua && ! User::role('ketua_tim')->where('aktif', true)->exists(),
        ]);
    }

    /** Hanya ketua tim sebagai penanggung jawab yang dapat memutuskan, termasuk terhadap super admin. */
    public function putuskan(FormLayanan $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasRole('ketua_tim'), 403);
        $item = $this->ubah($id, StatusCctv::Diajukan, [
            'status' => $request->validated('status'), 'catatan_keputusan' => $request->validated('catatan'),
            'diputuskan_oleh' => $request->user()->id, 'diputuskan_pada' => now(),
        ]);

        return back()->with('success', $item->kode.($item->status === StatusCctv::Disetujui->value ? ' disetujui dan diteruskan ke security.' : ' ditolak.'));
    }

    public function serah(FormLayanan $request, int $id): RedirectResponse
    {
        $item = $this->ubah($id, StatusCctv::Disetujui, [
            'status' => StatusCctv::Diserahkan->value, 'catatan_serah' => $request->validated('catatan'),
            'diserahkan_oleh' => $request->user()->id, 'diserahkan_pada' => now(),
        ]);

        return back()->with('success', 'Pemberian akses '.$item->kode.' tercatat.');
    }

    /** @param array<string, mixed> $isi */
    private function ubah(int $id, StatusCctv $dari, array $isi): AksesCctv
    {
        return DB::transaction(function () use ($id, $dari, $isi): AksesCctv {
            $item = AksesCctv::lockForUpdate()->findOrFail($id);
            if ($item->keadaan() !== $dari) {
                throw ValidationException::withMessages(['status' => 'Pengajuan '.$item->kode.' sudah diproses, statusnya '.lcfirst($item->keadaan()->label()).'.']);
            }
            $item->update($isi);

            return $item;
        });
    }
}
