<?php

namespace App\Domain\Master;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Penulis;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ImporMaster
{
    private const KOLOM = [
        'unit_kerja' => [
            'kode' => 'required|alpha_dash:ascii|max:50',
            'nama' => 'required|string|max:255',
            'jenis' => 'required|in:jurusan,bagian,ormawa',
        ],
        'prodi' => [
            'kode' => 'required|alpha_dash:ascii|max:50',
            'nama' => 'required|string|max:255',
            'jurusan_kode' => 'required|alpha_dash:ascii|max:50|exists:unit_kerja,kode,jenis,jurusan',
        ],
        'pegawai' => [
            'nip' => 'required|alpha_dash:ascii|max:50',
            'nama' => 'required|string|max:255',
            'unit_kerja_kode' => 'sometimes|alpha_dash:ascii|max:50|exists:unit_kerja,kode',
            'jabatan' => 'sometimes|string|max:255',
            'no_wa' => 'sometimes|regex:/^(\+62|62|0)8\d{7,12}$/',
            'aktif' => 'sometimes|boolean',
            'is_security' => 'sometimes|boolean',
        ],
        'mahasiswa_alumni' => [
            'nim' => 'required|alpha_dash:ascii|max:50',
            'nama' => 'required|string|max:255',
            'prodi_kode' => 'sometimes|alpha_dash:ascii|max:50|exists:prodi,kode',
            'angkatan' => 'sometimes|digits:4|integer|min:1900',
            'status' => 'sometimes|in:aktif,cuti,lulus,keluar',
            'tahun_lulus' => 'sometimes|digits:4|integer|min:1900',
            'nomor_ijazah' => 'sometimes|string|max:255',
            'tahap_ijazah' => 'sometimes|string|max:100',
            'gelombang' => 'sometimes|string|max:100',
            'no_wa' => 'sometimes|regex:/^(\+62|62|0)8\d{7,12}$/',
        ],
    ];

    private static function aturan(string $jenis): array
    {
        abort_unless(isset(self::KOLOM[$jenis]), 404);

        return self::KOLOM[$jenis];
    }

    public static function contoh(string $jenis): StreamedResponse
    {
        $aturan = self::aturan($jenis);

        return response()->streamDownload(function () use ($jenis, $aturan) {
            $buku = new Spreadsheet;
            $lembar = $buku->getActiveSheet()->setTitle($jenis);
            $lembar->fromArray(array_keys($aturan));
            $lembar->freezePane('A2');
            $lembar->getRowDimension(1)->setRowHeight(24);
            foreach (array_keys($aturan) as $i => $nama) {
                $kolom = Coordinate::stringFromColumnIndex($i + 1);
                $lembar->getColumnDimension($kolom)->setWidth(max(20, strlen($nama) + 6));
                $lembar->getStyle("$kolom:$kolom")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                $petunjuk = str_starts_with($aturan[$nama], 'required') ? 'Wajib diisi. ' : 'Opsional. Sel kosong mempertahankan data sebelumnya. ';
                $petunjuk .= match ($nama) {
                    'jenis' => 'jurusan, bagian, atau ormawa',
                    'status' => 'aktif, cuti, lulus, atau keluar',
                    'aktif','is_security' => 'Isi 1 untuk ya atau 0 untuk tidak.',
                    'unit_kerja_kode','jurusan_kode','prodi_kode' => 'Gunakan kode yang sudah terdaftar.',
                    'nim','nip' => 'Simpan sebagai teks agar semua digit tetap utuh.',
                    'nomor_ijazah' => 'Nomor manual yang sudah tersimpan akan dipertahankan.',
                    default => '',
                };
                $lembar->getComment($kolom.'1')->getText()->createText($petunjuk);
            }
            $lembar->getStyle("A1:{$kolom}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F6B4A']],
            ]);
            (new Penulis($buku))->save('php://output');
            $buku->disconnectWorksheets();
        }, 'contoh-'.$jenis.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private static function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }

    public static function impor(string $jenis, UploadedFile $file): int
    {
        $aturan = self::aturan($jenis);
        Validator::make(compact('file'), ['file' => 'required|file|extensions:xlsx|mimes:xlsx|max:10240'])->validate();
        try {
            $reader = (new Xlsx)->setReadDataOnly(true)->setReadEmptyCells(false);
            $info = $reader->listWorksheetInfo($file->path())[0] ?? null;
            if (! $info || $info['totalRows'] > 10001 || $info['totalColumns'] > count($aturan)) {
                self::gagal('Ikuti kolom pada contoh XLSX dan batasi setiap impor hingga 10.000 baris data.');
            }
            $reader->setLoadSheetsOnly([$info['worksheetName']]);
            $buku = $reader->load($file->path());
            $lembar = $buku->getSheet(0);
            $baris = $lembar->toArray(null, false, false);
            $buku->disconnectWorksheets();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            self::gagal('Berkas tidak dapat dibaca. Gunakan contoh XLSX yang disediakan.');
        }
        $judul = array_map(fn ($v) => strtolower(trim((string) $v)), array_shift($baris) ?? []);
        if (array_diff($judul, array_keys($aturan)) || count($judul) !== count(array_unique($judul))) {
            self::gagal('Judul kolom tidak dikenali atau berulang. Gunakan contoh XLSX yang disediakan.');
        }
        $kunci = array_key_first($aturan);

        return DB::transaction(function () use ($baris, $judul, $kunci, $jenis, $aturan) {
            $terbaca = [];
            foreach ($baris as $i => $nilai) {
                $n = $i + 2;
                $data = [];
                foreach ($judul as $j => $kolom) {
                    $isi = $nilai[$j] ?? null;
                    if ($isi === null || (is_string($isi) && trim($isi) === '')) {
                        continue;
                    }
                    if ($kolom === $kunci && is_numeric($isi) && ! is_string($isi) && ($isi > 999999999999999 || is_float($isi))) {
                        self::gagal("Baris $n, simpan $kunci sebagai teks agar digit tidak berubah.");
                    }
                    $isi = is_bool($isi) ? (string) (int) $isi : trim((string) $isi);
                    if (str_starts_with($isi, '=')) {
                        self::gagal("Baris $n berisi rumus. Gunakan nilai biasa.");
                    }
                    $data[$kolom] = $isi;
                }
                if (! $data) {
                    continue;
                }
                $cek = Validator::make($data, $aturan);
                if ($cek->fails()) {
                    $field = array_key_first($cek->failed());
                    self::gagal("Baris $n, periksa kolom $field. ".$cek->errors()->first());
                }
                $unik = strtoupper($data[$kunci]);
                if (isset($terbaca[$unik])) {
                    self::gagal("Baris $n, $kunci sudah digunakan pada baris ".$terbaca[$unik].'.');
                }
                $terbaca[$unik] = $n;
                if (isset($data['unit_kerja_kode'])) {
                    $data['unit_kerja_id'] = DB::table('unit_kerja')->where('kode', $data['unit_kerja_kode'])->firstOrFail()->id;
                    unset($data['unit_kerja_kode']);
                }
                $query = DB::table($jenis)->where($kunci, $data[$kunci]);
                $lama = $query->lockForUpdate()->first();
                if (isset($data['nomor_ijazah'])) {
                    if ($lama?->sumber_nomor_ijazah === 'manual') {
                        unset($data['nomor_ijazah']);
                    } else {
                        $data['sumber_nomor_ijazah'] = 'manual';
                    }
                }
                $data['updated_at'] = now();
                if ($lama) {
                    $query->update($data);
                } else {
                    DB::table($jenis)->insert($data + ['created_at' => now()]);
                }
            }
            if (! $terbaca) {
                self::gagal('Lembar pertama belum berisi data.');
            }

            return count($terbaca);
        });
    }
}
