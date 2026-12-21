<?php

namespace App\Domain\Tiket;

use App\Domain\Layanan\FormLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class KelolaTiket
{
    public function index(Request $request)
    {
        $staf = $request->is('panel/*');
        $jenis = Tiket::JENIS;
        $request->validate(['status' => 'nullable|in:belum,proses,selesai', 'jenis' => 'nullable|in:'.implode(',', array_keys($jenis)), 'saya' => 'nullable|boolean']);
        $daftar = Tiket::with(['pemohon.pegawai', 'petugas', 'kontak'])
            ->when(! $staf, fn ($q) => $q->where('pemohon_id', auth()->id()))
            ->when($staf && $request->boolean('saya'), fn ($q) => $q->where('petugas_id', auth()->id()))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', (string) $request->string('jenis')))
            ->orderByDesc('mendesak')->latest('id')->get()->groupBy('status');

        return view('layanan.tiket', compact('staf', 'jenis', 'daftar'));
    }

    private function kontak($file): array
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
            $judul = array_map(fn ($v) => str_replace(' ', '_', strtolower(trim((string) $v))), array_shift($baris));
            $hasil = [];
            foreach ($baris as $row) {
                if (! array_filter($row)) {
                    continue;
                }
                $r = array_combine($judul, $row);
                $hp = trim((string) ($r['no_wa'] ?? ''));
                $nama = trim((string) ($r['nama'] ?? ''));
                $kode = (string) ($r['nim_atau_kode'] ?? $r['nim'] ?? '');
                if (! $nama || ! $hp || max(strlen($nama), strlen($hp), strlen($kode)) > 255) {
                    throw new \UnexpectedValueException;
                }
                $hasil[] = ['nama' => $nama, 'no_wa' => $hp, 'nim_atau_kode' => $kode];
            }
            if (! $hasil) {
                throw new \UnexpectedValueException;
            }

            return $hasil;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['lampiran' => 'Gunakan XLSX berisi nama, nim_atau_kode, no_wa. Maksimal 5.000 kontak.']);
        }
    }

    public function baru(FormLayanan $request)
    {
        $data = $request->safe()->except('lampiran');
        $wita = now('Asia/Makassar');
        $data['tenggat'] = (match ($data['tenggat']) {
            'besok' => $wita->addDay(),'minggu_ini' => $wita->endOfWeek(),default => $wita,
        })->toDateString();
        $kontak = [];
        if ($file = $request->file('lampiran')) {
            if (str_starts_with($data['jenis'], 'hubungi_') && strtolower($file->extension()) === 'xlsx') {
                $kontak = $this->kontak($file);
            }
            $data['lampiran_path'] = unggah($file, 'tiket');
        }
        $data['progres_total'] = count($kontak) ?: ($data['progres_total'] ?? 1);
        $tiket = DB::transaction(function () use ($data, $kontak) {
            $item = Tiket::create($data + ['kode' => nomor('tiket'), 'pemohon_id' => auth()->id()]);
            $item->kontak()->createMany($kontak);

            return $item;
        });

        return redirect('/tiket')->with('success', 'Tiket '.$tiket->kode.' diajukan.');
    }

    public function ambil(FormLayanan $request, int $id)
    {
        DB::transaction(function () use ($id) {
            $item = Tiket::lockForUpdate()->findOrFail($id);
            abort_unless($item->status === StatusTiket::Belum->value, 409);
            $item->update(['status' => StatusTiket::Proses->value, 'petugas_id' => auth()->id()]);
        });

        return back()->with('success', 'Tiket masuk ke pekerjaan Anda.');
    }

    public function progres(FormLayanan $request, int $id)
    {
        DB::transaction(function () use ($id, $request) {
            $item = Tiket::lockForUpdate()->findOrFail($id);
            abort_unless($item->petugas_id == auth()->id() && $item->status === StatusTiket::Proses->value, 403);
            if ($item->kontak()->exists()) {
                foreach ($request->validated('kontak', []) as $k => $row) {
                    $item->kontak()->findOrFail($k)->update($row);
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
