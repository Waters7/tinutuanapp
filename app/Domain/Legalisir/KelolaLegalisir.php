<?php

namespace App\Domain\Legalisir;

use App\Domain\Laporan\UnduhData;
use App\Domain\Layanan\FormLayanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KelolaLegalisir
{
    private function kunjungan(string $nim): Query
    {
        return DB::table('kunjungan as k')->join('pengunjung as p', 'k.pengunjung_id', '=', 'p.id')
            ->whereNull('k.deleted_at')->whereNull('p.deleted_at')->where('p.nim', $nim);
    }

    private function bolehDiterima(object $alumni): bool
    {
        return $alumni->status === 'lulus' && in_array($alumni->tahap_ijazah, [null, '', 'terbit', 'siap_diambil', 'diambil'], true);
    }

    public function index(Request $request): View|BinaryFileResponse
    {
        $request->validate(['nim' => 'nullable|string|max:30', 'q' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::enum(StatusLegalisir::class)]]);
        $nim = $request->input('nim');
        $alumni = $nim ? lulusan($nim) : null;
        $boleh = ! $alumni || $this->bolehDiterima($alumni);
        $prodi = $nim && ! $alumni ? DB::table('prodi')->orderBy('nama')->pluck('nama', 'kode') : [];
        $kunjungan = $nim ? $this->kunjungan($nim)->latest('k.waktu_masuk')->limit(10)->get(['k.kode', 'k.waktu_masuk']) : [];
        $tahapan = StatusLegalisir::cases();
        $daftar = Legalisir::join('mahasiswa_alumni as m', 'm.id', '=', 'legalisir.mahasiswa_alumni_id')
            ->leftJoin('kunjungan as k', 'k.id', '=', 'legalisir.kunjungan_id')
            ->select('legalisir.*', 'm.nama', 'm.nim', 'm.no_wa', 'k.kode as kode_kunjungan')
            ->when($request->filled('status'), fn (Builder $q) => $q->where('legalisir.status', $request->status))
            ->when($request->filled('q'), function (Builder $q) use ($request): void {
                $term = '%'.$request->q.'%';
                $q->where(fn (Builder $q) => $q->whereLike('m.nama', $term)->orWhereLike('m.nim', $term)
                    ->orWhereLike('legalisir.nomor', $term)->orWhereLike('legalisir.nomor_ijazah', $term)->orWhereLike('k.kode', $term));
            })->latest('legalisir.id');
        if ($request->query('format') === 'xlsx') {
            return UnduhData::xlsx('legalisir', ['Nomor', 'Nama', 'NIM', 'Jenis dokumen', 'Lembar', 'Nomor ijazah', 'Status', 'Diterima (WITA)', 'Diambil oleh', 'Diambil (WITA)'],
                $daftar->limit(UnduhData::BATAS + 1)->get(), fn (Legalisir $r): array => [
                    $r->nomor, $r->nama, $r->nim, UnduhData::label($r->jenis_dokumen), $r->jumlah_lembar, $r->nomor_ijazah,
                    UnduhData::label($r->status), UnduhData::waktu($r->created_at), $r->diambil_oleh, UnduhData::waktu($r->diambil_pada),
                ]);
        }
        $daftar = $daftar->paginate(30)->withQueryString();
        $jumlah = Legalisir::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        return view('layanan.legalisir', compact('jumlah', 'alumni', 'boleh', 'prodi', 'kunjungan', 'tahapan', 'daftar', 'nim'));
    }

    private function alumni(FormLayanan $request): object
    {
        $nim = $request->validated('nim');
        $query = DB::table('mahasiswa_alumni')->where('nim', $nim);
        if ($request->boolean('manual')) {
            $baru = $query->insertOrIgnore([
                'nim' => $nim, 'nama' => $request->validated('nama'), 'prodi_kode' => $request->validated('prodi_kode'),
                'status' => 'lulus', 'tahap_ijazah' => 'terbit', 'no_wa' => $request->validated('no_wa'),
                'nomor_ijazah' => $request->validated('nomor_ijazah'), 'sumber_nomor_ijazah' => 'manual',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $baru) {
                throw ValidationException::withMessages(['nim' => 'Data alumni sudah tersedia. Periksa kembali data NIM sebelum menerima permohonan.']);
            }
        }
        $alumni = $query->lockForUpdate()->first();
        if (! $alumni || ! $this->bolehDiterima($alumni)) {
            throw ValidationException::withMessages(['nim' => 'Pastikan alumni sudah lulus dan ijazah telah terbit.']);
        }
        if (! $request->boolean('manual') && $request->has('nomor_awal') && $request->nomor_awal !== $alumni->nomor_ijazah) {
            throw ValidationException::withMessages(['nim' => 'Nomor ijazah telah berubah. Periksa kembali data alumni.']);
        }
        if (! $alumni->no_wa && $request->filled('no_wa')) {
            $query->update(['no_wa' => $request->validated('no_wa'), 'updated_at' => now()]);
        }

        return $alumni;
    }

    public function baru(FormLayanan $request): RedirectResponse
    {
        $data = $request->validated();
        lulusan($data['nim']);
        $record = DB::transaction(function () use ($request, $data): Legalisir {
            $m = $this->alumni($request);
            $ijazah = $data['nomor_ijazah'] ?? $m->nomor_ijazah;
            if (! $ijazah) {
                throw ValidationException::withMessages(['nomor_ijazah' => 'Isi nomor ijazah yang sudah terbit.']);
            }
            $kunjunganId = null;
            if ($request->filled('kunjungan')) {
                $kunjunganId = $this->kunjungan($m->nim)->where('k.kode', $data['kunjungan'])->lockForUpdate()->value('k.id');
                if (! $kunjunganId) {
                    throw ValidationException::withMessages(['kunjungan' => 'Kode kunjungan tidak ditemukan untuk NIM ini.']);
                }
            }
            $sumber = $ijazah === $m->nomor_ijazah ? ($m->sumber_nomor_ijazah ?? 'manual') : 'manual';
            if ($ijazah !== $m->nomor_ijazah) {
                DB::table('mahasiswa_alumni')->where('id', $m->id)->update(['nomor_ijazah' => $ijazah, 'sumber_nomor_ijazah' => 'manual', 'updated_at' => now()]);
            }

            return Legalisir::create([
                'nomor' => nomor('legalisir'), 'mahasiswa_alumni_id' => $m->id, 'jenis_dokumen' => $data['jenis_dokumen'],
                'jumlah_lembar' => $data['jumlah_lembar'], 'nomor_ijazah' => $ijazah, 'sumber_nomor_ijazah' => $sumber,
                'kunjungan_id' => $kunjunganId,
            ]);
        });

        return redirect()->route('legalisir.index')->with('success', 'Permohonan diterima dengan nomor '.$record->nomor);
    }

    public function koreksi(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $item = Legalisir::lockForUpdate()->findOrFail($id);
            abort_unless($item->dapatDikoreksi(), 409, 'Dokumen sudah ditandatangani.');
            $item->update($request->validated());
            audit('legalisir.koreksi', ['id' => $item->id]);
        });

        return back()->with('success', 'Data permohonan diperbaiki.');
    }

    public function batal(FormLayanan $request, int $id): RedirectResponse
    {
        $nomor = DB::transaction(function () use ($id): string {
            $item = Legalisir::lockForUpdate()->findOrFail($id);
            abort_unless($item->status === StatusLegalisir::Diterima->value, 409, 'Permohonan sudah diproses.');
            $item->delete();

            return $item->nomor;
        });

        return back()->with('success', 'Permohonan '.$nomor.' dibatalkan. Nomornya tidak dipakai ulang.');
    }

    public function formCek(): View
    {
        return view('layanan.cek-legalisir', ['tahapan' => StatusLegalisir::cases()]);
    }

    /** Alumni mencocokkan nomor dan NIM. Nama serta nomor ijazah tidak ditampilkan. */
    public function cek(Request $request): RedirectResponse
    {
        $data = $request->validate(['nomor' => 'required|string|max:255', 'nim' => 'required|string|max:30']);
        $item = Legalisir::whereIn('nomor', [trim($data['nomor']), strtoupper(trim($data['nomor']))])
            ->whereIn('mahasiswa_alumni_id', DB::table('mahasiswa_alumni')->where('nim', trim($data['nim']))->select('id'))->first();
        if (! $item) {
            throw ValidationException::withMessages(['nomor' => 'Nomor legalisir dan NIM tidak cocok. Periksa kembali keduanya.']);
        }

        return redirect()->route('legalisir.cek')->with('hasil', $item->only('nomor', 'status', 'jenis_dokumen', 'jumlah_lembar') + [
            'diperbarui' => $item->updated_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('j F Y H.i'),
        ]);
    }

    public function tahap(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $item = Legalisir::lockForUpdate()->findOrFail($id);
            abort_unless($item->status === $request->status, 409, 'Status permohonan berubah.');
            $berikut = StatusLegalisir::from($item->status)->berikutnya();
            $item->status = $berikut->value;
            if ($berikut === StatusLegalisir::Diambil) {
                $item->diambil_oleh = $request->diambil_oleh;
                $item->diambil_pada = now();
            }
            $item->save();
        });

        return back()->with('success', 'Status legalisir diperbarui.');
    }
}
