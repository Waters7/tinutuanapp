<?php

namespace App\Domain\Tiket;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Laporan\UnduhData;
use App\Domain\Layanan\FormLayanan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as PenulisXlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaTiket
{
    private const BATAS_SELESAI = 30;

    /** @return Builder<User> */
    private function petugas(): Builder
    {
        return User::role(['admin_layanan', 'super_admin'])->where('aktif', true);
    }

    private function daftar(bool $staf): Builder
    {
        return Tiket::with(['pemohon.pegawai.unitKerja', 'petugas'])
            ->withCount(['kontak',
                'kontak as terhubung' => fn (Builder $q) => $q->where('status', StatusKontak::Terhubung->value),
                'kontak as tidak_aktif' => fn (Builder $q) => $q->where('status', StatusKontak::TidakAktif->value),
            ])->when(! $staf, fn (Builder $q) => $q->where('pemohon_id', auth()->id()));
    }

    public function index(Request $request): View|BinaryFileResponse
    {
        $staf = $request->is('panel/*');
        $jenis = Tiket::JENIS;
        $request->validate(['status' => 'nullable|in:belum,proses,selesai', 'jenis' => 'nullable|in:kontak,'.implode(',', array_keys($jenis)), 'saya' => 'nullable|boolean',
            'q' => 'nullable|string|max:100', 'prioritas' => 'nullable|in:mendesak,hari_ini,terlambat']);
        $tenggat = $this->tenggat();
        if (! $staf && $request->boolean('baru')) {
            return view('layanan.tiket', compact('staf', 'jenis', 'tenggat'));
        }
        $hari = $tenggat['hari_ini']->toDateString();
        $query = $this->daftar($staf)
            ->when($staf && $request->boolean('saya'), fn (Builder $q) => $q->where('petugas_id', auth()->id()))
            ->when($request->filled('jenis'), fn (Builder $q) => $request->jenis === 'kontak'
                ? $q->whereIn('jenis', array_filter(array_keys($jenis), fn (string $nilai): bool => str_starts_with($nilai, 'hubungi_')))
                : $q->where('jenis', $request->jenis))
            ->when($request->filled('q'), function (Builder $q) use ($request): void {
                $cari = '%'.$request->q.'%';
                $q->where(fn (Builder $q) => $q->whereLike('kode', $cari)->orWhereLike('rincian', $cari)->orWhereLike('nama_pemohon', $cari)->orWhereLike('unit_pemohon', $cari)
                    ->orWhereHas('pemohon', fn (Builder $q) => $q->whereLike('name', $cari)));
            })
            ->when($request->prioritas === 'mendesak', fn (Builder $q) => $q->where('mendesak', true))
            ->when($request->prioritas === 'hari_ini', fn (Builder $q) => $q->whereDate('tenggat', $hari))
            ->when($request->prioritas === 'terlambat', fn (Builder $q) => $q->where('tenggat', '<', $hari)->where('status', '!=', StatusTiket::Selesai->value));
        if ($request->query('format') === 'xlsx') {
            return UnduhData::xlsx('tiket', ['Kode', 'Jenis', 'Pemohon', 'Unit', 'Rincian', 'Tenggat', 'Mendesak', 'Status', 'Petugas', 'Selesai', 'Total', 'Catatan hasil', 'Dibuat (WITA)'],
                $query->latest('id')->limit(UnduhData::BATAS + 1)->get(), fn (Tiket $t): array => [
                    $t->kode, $jenis[$t->jenis] ?? $t->jenis, $t->namaPemohon(), $t->unitPemohon(), $t->rincian, $t->tenggat->toDateString(),
                    $t->mendesak ? 'Ya' : 'Tidak', UnduhData::label($t->status), $t->petugas?->name, $t->progres_selesai, $t->progres_total, $t->catatan_hasil, UnduhData::waktu($t->created_at),
                ]);
        }
        $selesai = (clone $query)->where('status', StatusTiket::Selesai->value);
        $daftar = $query->where('status', '!=', StatusTiket::Selesai->value)
            ->orderByDesc('mendesak')->orderBy('tenggat')->latest('id')->get()
            ->concat((clone $selesai)->latest('updated_at')->latest('id')->limit(self::BATAS_SELESAI)->get())
            ->groupBy('status');
        $jumlahSelesai = $selesai->count();
        $rekan = $staf ? $this->petugas()->orderBy('name')->pluck('name', 'id') : collect();

        return view('layanan.tiket', compact('staf', 'jenis', 'daftar', 'jumlahSelesai', 'rekan'));
    }

    /** Formulir tanpa masuk. Pegawai yang sudah masuk memakai daftar tiketnya sendiri. */
    public function publik(Request $request): View|RedirectResponse
    {
        if ($request->user()?->can('kelola tiket sendiri')) {
            return redirect()->route('tiket.saya', ['baru' => 1]);
        }

        return view('layanan.bantuan', ['jenis' => Tiket::JENIS, 'tenggat' => $this->tenggat()]);
    }

    public function formCek(): View
    {
        return view('layanan.cek-bantuan', ['hasil' => session('hasil'), 'tiket' => null]);
    }

    /** Kode tiket berurutan dan mudah ditebak, sehingga halaman ini hanya memberi tahu kemajuannya. */
    public function cek(Request $request): RedirectResponse
    {
        $data = $request->validate(['kode' => 'required|string|max:60', 'no_wa' => 'required|string|max:20']);
        $tiket = Tiket::whereNull('pemohon_id')->where('no_wa', app(TautanWhatsapp::class)->normalisasi($data['no_wa']))->latest('id')->get()
            ->first(fn (Tiket $milik): bool => $this->kodeSama($milik->kode, $data['kode']));
        if (! $tiket) {
            throw ValidationException::withMessages(['kode' => 'Kode atau nomor WhatsApp tidak cocok dengan permintaan mana pun.']);
        }

        return to_route('bantuan.cek')->with('hasil', $tiket->ringkas());
    }

    /** Huruf kecil, tanda pisah dan nol di depan boleh berbeda, misalnya "tk 1" untuk TK-0001. */
    private function kodeSama(string $kode, string $ketikan): bool
    {
        $rapikan = fn (string $teks): string => preg_replace('/[^A-Z0-9]|(?<!\d)0+(?=\d)/', '', strtoupper($teks));

        return $rapikan($kode) === $rapikan($ketikan);
    }

    /** Hasil hanya terbuka lewat tautan yang dikirim petugas ke WhatsApp pemohon. */
    public function hasil(Request $request, Tiket $tiket): View|StreamedResponse
    {
        abort_unless($tiket->pemohon_id === null && $tiket->status === StatusTiket::Selesai->value, 404);
        if ($request->query('unduh') === 'xlsx') {
            return $this->unduhHasil($tiket);
        }
        if ($request->query('unduh') === 'pdf') {
            abort_unless($tiket->hasil_path && Storage::disk('local')->exists($tiket->hasil_path), 404);

            return Storage::disk('local')->response($tiket->hasil_path, 'hasil-'.$tiket->kode.'.pdf', ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        }

        return view('layanan.cek-bantuan', ['hasil' => $tiket->ringkas(), 'tiket' => $tiket->loadCount('kontak')]);
    }

    /** @return array{hari_ini: CarbonInterface, besok: CarbonInterface, minggu_ini: CarbonInterface} */
    private function tenggat(): array
    {
        $hari = now('Asia/Makassar')->locale('id')->toImmutable();

        return ['hari_ini' => $hari, 'besok' => $hari->addDay(), 'minggu_ini' => $hari->endOfWeek(CarbonInterface::SUNDAY)];
    }

    public function contohKontak(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $buku = new Spreadsheet;
            $lembar = $buku->getActiveSheet();
            $lembar->setTitle('Kontak');
            $lembar->fromArray(['nama', 'nim_atau_kode', 'no_wa']);
            $lembar->getStyle('B:C')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            $lembar->getStyle('A1:C1')->getFont()->setBold(true);
            foreach (['A' => 35, 'B' => 24, 'C' => 24] as $kolom => $lebar) {
                $lembar->getColumnDimension($kolom)->setWidth($lebar);
            }
            $lembar->freezePane('A2');
            (new PenulisXlsx($buku))->save('php://output');
            $buku->disconnectWorksheets();
        }, 'daftar-kontak.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function panggilan(Request $request, int $id): View|StreamedResponse|RedirectResponse
    {
        $staf = $request->is('panel/*');
        $jenis = Tiket::JENIS;
        $item = $this->daftar($staf)->has('kontak')->findOrFail($id);
        $selesai = $item->status === StatusTiket::Selesai->value;
        abort_unless($selesai || ($staf && $item->petugas_id === auth()->id()), 403);
        $request->validate(['q' => 'nullable|string|max:100', 'filter' => 'nullable|in:belum,terhubung,tidak_aktif', 'unduh' => 'nullable|boolean']);
        if ($request->boolean('unduh')) {
            abort_unless($selesai, 403);

            return $this->unduhHasil($item);
        }
        $kontak = $item->kontak()->getQuery()
            ->when($request->filled('filter'), fn (Builder $q) => $q->where('status', $request->filter))
            ->when($request->filled('q'), function (Builder $q) use ($request): void {
                $cari = '%'.$request->q.'%';
                $q->where(fn (Builder $q) => $q->whereLike('nama', $cari)->orWhereLike('nim_atau_kode', $cari)->orWhereLike('no_wa', $cari));
            })
            ->orderBy('id')->paginate(25)->withQueryString();
        if ($kontak->currentPage() > $kontak->lastPage()) {
            $request->session()->reflash();

            return redirect($kontak->url($kontak->lastPage()));
        }

        return view('layanan.tiket', compact('staf', 'jenis', 'item', 'kontak'));
    }

    private function unduhHasil(Tiket $item): StreamedResponse
    {
        return response()->streamDownload(function () use ($item): void {
            $buku = new Spreadsheet;
            $lembar = $buku->getActiveSheet();
            $lembar->fromArray(['Nama', 'NIM atau kode', 'No. WA', 'Status', 'Catatan']);
            foreach (['A' => 35, 'B' => 22, 'C' => 20, 'D' => 18, 'E' => 52] as $kolom => $lebar) {
                $lembar->getColumnDimension($kolom)->setWidth($lebar);
            }
            $lembar->freezePane('A2');
            $nomor = 2;
            foreach ($item->kontak()->lazyById(250) as $orang) {
                foreach ([$orang->nama, $orang->nim_atau_kode, $orang->no_wa, ucfirst(str_replace('_', ' ', $orang->status)), $orang->catatan] as $kolom => $isi) {
                    $lembar->setCellValueExplicit([$kolom + 1, $nomor], (string) $isi, DataType::TYPE_STRING);
                }
                $nomor++;
            }
            (new PenulisXlsx($buku))->save('php://output');
            $buku->disconnectWorksheets();
        }, 'hasil-'.$item->kode.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }

    /** @return list<array{nama:string,no_wa:string,nim_atau_kode:string}> */
    private function kontak(UploadedFile $file): array
    {
        try {
            $pembaca = new Xlsx;
            $pembaca->setReadDataOnly(true);
            $info = $pembaca->listWorksheetInfo($file->getRealPath());
            if (count($info) !== 1 || $info[0]['totalRows'] > 5001 || $info[0]['totalColumns'] > 3) {
                throw new \UnexpectedValueException;
            }
            $lembar = $pembaca->load($file->getRealPath())->getActiveSheet();
            $n = $lembar->getHighestDataRow();
            if ($n < 2 || $n > 5001) {
                throw new \UnexpectedValueException;
            }
            $baris = $lembar->rangeToArray("A1:C$n", null, false, false);
            $lembar->getParent()->disconnectWorksheets();
            $judul = array_map(fn ($v) => str_replace(' ', '_', strtolower(trim((string) $v))), array_shift($baris));
            $hasil = [];
            foreach ($baris as $urutan => $row) {
                if (! array_filter($row)) {
                    continue;
                }
                $r = array_combine($judul, $row);
                $hp = trim((string) ($r['no_wa'] ?? ''));
                $nama = trim((string) ($r['nama'] ?? ''));
                $kode = (string) ($r['nim_atau_kode'] ?? $r['nim'] ?? '');
                if (! $nama || ! $hp || max(strlen($nama), strlen($hp), strlen($kode)) > 255) {
                    $nomor = $urutan + 2;
                    throw ValidationException::withMessages(['lampiran' => "Periksa baris $nomor. Nama dan no_wa wajib terisi. Maksimal 255 karakter per kolom."]);
                }
                $hasil[] = ['nama' => $nama, 'no_wa' => $hp, 'nim_atau_kode' => $kode];
            }
            if (! $hasil) {
                throw new \UnexpectedValueException;
            }

            return $hasil;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['lampiran' => 'Gunakan XLSX berisi nama, nim_atau_kode, no_wa. Maksimal 5.000 kontak.']);
        }
    }

    public function baru(FormLayanan $request): RedirectResponse
    {
        $publik = $request->routeIs('bantuan.baru');
        $data = $request->safe()->except('lampiran');
        $data['tenggat'] = $this->tenggat()[$data['tenggat']]->toDateString();
        if ($publik) {
            $data['no_wa'] = app(TautanWhatsapp::class)->normalisasi($data['no_wa']);
        }
        $kontak = [];
        if ($file = $request->file('lampiran')) {
            if (str_starts_with($data['jenis'], 'hubungi_') && strtolower($file->extension()) === 'xlsx') {
                $kontak = $this->kontak($file);
            }
            $data['lampiran_path'] = unggah($file, 'tiket');
        }
        $data['progres_total'] = count($kontak) ?: ($data['progres_total'] ?? 1);
        $tiket = DB::transaction(function () use ($data, $kontak, $publik) {
            $item = Tiket::create($data + ['kode' => nomor('tiket'), 'pemohon_id' => $publik ? null : auth()->id()]);
            $atribut = ['tiket_id' => $item->id, 'dibuat_oleh' => auth()->id(), 'created_at' => now(), 'updated_at' => now()];
            foreach (array_chunk($kontak, 100) as $bagian) {
                Kontak::insert(array_map(fn (array $baris): array => $baris + $atribut, $bagian));
            }

            return $item;
        });

        return $publik ? to_route('bantuan')->with('terkirim', ['kode' => $tiket->kode, 'jenis' => $tiket->jenis])
            : redirect()->route('tiket.saya')->with('success', 'Tiket '.$tiket->kode.' diajukan.');
    }

    public function ambil(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($id) {
            $item = Tiket::lockForUpdate()->findOrFail($id);
            abort_unless($item->status === StatusTiket::Belum->value, 409);
            $item->update(['status' => StatusTiket::Proses->value, 'petugas_id' => auth()->id()]);
        });

        return back()->with('success', 'Tiket masuk ke pekerjaan Anda.');
    }

    /** Petugas melepas atau mengalihkan tiketnya. Super admin dapat membantu saat petugas berhalangan. */
    public function alih(FormLayanan $request, int $id): RedirectResponse
    {
        $tujuan = $request->integer('petugas_id') ?: null;
        DB::transaction(function () use ($id, $tujuan): void {
            $item = Tiket::lockForUpdate()->findOrFail($id);
            abort_unless($item->petugas_id === auth()->id() || auth()->user()->hasRole('super_admin'), 403);
            if ($item->status !== StatusTiket::Proses->value) {
                throw ValidationException::withMessages(['petugas_id' => 'Hanya tiket yang sedang diproses yang dapat dialihkan.']);
            }
            if ($tujuan && ($tujuan === $item->petugas_id || ! $this->petugas()->whereKey($tujuan)->exists())) {
                throw ValidationException::withMessages(['petugas_id' => 'Pilih petugas aktif lain untuk menerima tiket ini.']);
            }
            $lama = $item->petugas_id;
            $item->update(['petugas_id' => $tujuan, 'status' => $tujuan ? StatusTiket::Proses->value : StatusTiket::Belum->value]);
            audit('tiket.alih', ['id' => $item->id, 'dari' => $lama, 'ke' => $tujuan]);
        });

        return redirect()->route('tiket.panel')->with('success', $tujuan ? 'Tiket dialihkan. Progresnya tetap tersimpan.' : 'Tiket dilepas dan dapat diambil petugas lain.');
    }

    public function batal(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $item = Tiket::where('pemohon_id', auth()->id())->lockForUpdate()->findOrFail($id);
            if (! $item->dapatDibatalkan()) {
                throw ValidationException::withMessages(['tiket' => 'Tiket sudah dikerjakan. Hubungi petugas layanan terpadu.']);
            }
            $item->delete();
        });

        return redirect()->route('tiket.saya')->with('success', 'Permintaan bantuan dibatalkan.');
    }

    /** Permintaan tanpa akun dapat ganda atau bukan dari pegawai, sehingga petugas boleh menghapusnya sebelum dikerjakan. */
    public function hapus(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $item = Tiket::whereNull('pemohon_id')->lockForUpdate()->findOrFail($id);
            if (! $item->dapatDibatalkan()) {
                throw ValidationException::withMessages(['tiket' => 'Tiket sudah dikerjakan. Selesaikan dengan catatan hasil.']);
            }
            $item->delete();
        });

        return redirect()->route('tiket.panel')->with('success', 'Permintaan bantuan dihapus dari daftar.');
    }

    public function progres(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($id, $request) {
            $item = Tiket::lockForUpdate()->findOrFail($id);
            abort_unless($item->petugas_id == auth()->id() && $item->status === StatusTiket::Proses->value, 403);
            $perubahan = $request->validated('kontak') ?? [];
            $kontak = $item->kontak()->whereIn('id', array_keys($perubahan))->lockForUpdate()->get();
            abort_unless(count($perubahan) === $kontak->count() && $kontak->every(fn (Kontak $orang): bool => isset($perubahan[$orang->id])), 404);
            if ($request->has('versi') && $item->versi($kontak) !== $request->versi) {
                throw ValidationException::withMessages(['versi' => 'Progres sudah berubah di halaman lain. Periksa data terbaru sebelum menyimpan kembali.']);
            }
            if ($item->kontak()->exists()) {
                foreach ($kontak as $orang) {
                    $orang->update($perubahan[$orang->id]);
                }
                $item->progres_selesai = $item->kontak()->whereIn('status', [StatusKontak::Terhubung->value, StatusKontak::TidakAktif->value])->count();
                if ($request->boolean('selesai') && $item->progres_selesai < $item->progres_total) {
                    throw ValidationException::withMessages(['kontak' => 'Perbarui semua kontak sebelum menyelesaikan tiket.']);
                }
            } else {
                $item->progres_total = $request->progres_total ?? $item->progres_total;
                $item->progres_selesai = $request->progres_selesai ?? $item->progres_selesai;
                if ($item->progres_selesai > $item->progres_total) {
                    throw ValidationException::withMessages(['progres_selesai' => 'Progres melebihi jumlah pekerjaan.']);
                }
            }
            if ($request->hasFile('hasil')) {
                $item->hasil_path = unggah($request->file('hasil'), 'tiket');
            }
            $item->catatan_hasil = $request->catatan_hasil ?? $item->catatan_hasil;
            if ($request->boolean('selesai')) {
                if (! $item->hasil_path && ! $item->catatan_hasil && ! $item->kontak()->exists()) {
                    throw ValidationException::withMessages(['hasil' => 'Isi catatan atau unggah hasil PDF.']);
                }
                $item->status = StatusTiket::Selesai->value;
                $item->progres_selesai = $item->progres_total;
            }
            $item->save();
        });

        return back()->with('success', 'Progres tiket diperbarui.');
    }
}
