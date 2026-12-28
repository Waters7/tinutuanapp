<?php

namespace App\Domain\Keamanan;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Penulis;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Format Excel jadwal jaga. Berkas yang diunduh dapat diisi lalu diunggah kembali. */
final class LembarJaga
{
    public const WARNA = ['P' => 'FFF2CF', 'S' => 'DCEBFA', 'M' => '2F4A7C', 'L' => 'E4E9E5'];

    private const JUDUL_NAMA = 'Nama petugas';

    private const PENUTUP = 'Jumlah jaga ';

    /** @param  Collection<int, JadwalJaga>  $daftar */
    public static function unduh(string $pos, CarbonImmutable $bulan, Collection $daftar): StreamedResponse
    {
        $hari = $bulan->daysInMonth;
        $buku = new Spreadsheet;
        $lembar = $buku->getActiveSheet()->setTitle('Jadwal jaga');
        $kolom = fn (int $tanggal): string => Coordinate::stringFromColumnIndex($tanggal + 2);
        $akhir = $kolom($hari);
        $total = $kolom($hari + 1);

        $lembar->setCellValue('A1', 'JADWAL JAGA SECURITY POLTEKKES KEMENKES MANADO');
        $lembar->setCellValue('A2', 'Pos')->setCellValueExplicit('B2', $pos, DataType::TYPE_STRING);
        $lembar->setCellValue('A3', 'Bulan')->setCellValueExplicit('B3', $bulan->format('Y-m'), DataType::TYPE_STRING);
        $keterangan = collect(ShiftJaga::aktif())->map(fn (array $shift, string $kode): string => $kode.' = '.$shift['nama'].' '.ShiftJaga::jam($shift))->push('L = Libur')->implode('   ');
        $lembar->setCellValue('C2', $keterangan)->setCellValue('C3', 'Isi kode pada tiap tanggal, lalu unggah berkas ini di menu Jadwal jaga.');
        $lembar->setCellValue('A5', 'No')->setCellValue('B5', self::JUDUL_NAMA)->setCellValue($total.'5', 'Jaga');
        for ($t = 1; $t <= $hari; $t++) {
            $tanggal = $bulan->setDay($t);
            $lembar->setCellValue($kolom($t).'4', $tanggal->locale('id')->translatedFormat('D'))->setCellValue($kolom($t).'5', $t);
            $lembar->getColumnDimension($kolom($t))->setWidth(4.3);
            if ($tanggal->isWeekend()) {
                $lembar->getStyle($kolom($t).'4:'.$kolom($t).'5')->getFont()->getColor()->setRGB('AF3724');
            }
        }

        $baris = max(15, $daftar->count() + 3);
        $bawah = 5 + $baris;
        for ($i = 0; $i < $baris; $i++) {
            $r = 6 + $i;
            $lembar->setCellValue("A$r", $i + 1)->setCellValue($total.$r, "=COUNTIF(C$r:$akhir$r,\"P\")+COUNTIF(C$r:$akhir$r,\"S\")+COUNTIF(C$r:$akhir$r,\"M\")");
            if ($petugas = $daftar->get($i)) {
                $lembar->setCellValueExplicit("B$r", $petugas->nama, DataType::TYPE_STRING);
                for ($t = 1; $t <= $hari; $t++) {
                    if ($petugas->kode($t) !== JadwalJaga::KOSONG) {
                        $lembar->setCellValue($kolom($t).$r, $petugas->kode($t));
                    }
                }
            }
        }
        $r = $bawah;
        foreach (ShiftJaga::aktif() as $kode => $shift) {
            $lembar->setCellValue('B'.++$r, self::PENUTUP.strtolower($shift['nama']));
            for ($t = 1; $t <= $hari; $t++) {
                $lembar->setCellValue($kolom($t).$r, "=COUNTIF({$kolom($t)}6:{$kolom($t)}$bawah,\"$kode\")");
            }
        }

        $isi = "C6:$akhir$bawah";
        $pilihan = (new DataValidation)->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)->setShowErrorMessage(true)
            ->setErrorTitle('Kode shift')->setError('Isi dengan P, S, M atau L.')->setFormula1('"'.implode(',', array_keys(JadwalJaga::KODE)).'"');
        $lembar->setDataValidation($isi, $pilihan);
        $aturan = [];
        foreach (self::WARNA as $kode => $warna) {
            $satu = (new Conditional)->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_EQUAL)->addCondition('"'.$kode.'"');
            $satu->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB($warna);
            $satu->getStyle()->getFont()->getColor()->setRGB($kode === 'M' ? 'FFFFFF' : '14211B');
            $aturan[] = $satu;
        }
        $lembar->getStyle($isi)->setConditionalStyles($aturan);
        $lembar->getStyle("A5:$total$r")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('C9D3CC');
        $lembar->getStyle("A4:{$total}5")->getFont()->setBold(true);
        $lembar->getStyle("A5:{$total}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E1EEE6');
        $lembar->getStyle("C4:$total$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $lembar->getColumnDimension('A')->setWidth(7);
        $lembar->getColumnDimension('B')->setWidth(30);
        $lembar->getColumnDimension($total)->setWidth(7);
        $lembar->freezePane('C6');
        $lembar->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);

        return response()->streamDownload(function () use ($buku): void {
            (new Penulis($buku))->save('php://output');
            $buku->disconnectWorksheets();
        }, 'jadwal-jaga-'.str($pos)->slug().'-'.$bulan->format('Y-m').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return list<array{nama: string, pola: string}> */
    public static function baca(UploadedFile $file, string $pos, CarbonImmutable $bulan): array
    {
        try {
            $pembaca = (new Xlsx)->setReadDataOnly(true)->setReadEmptyCells(false);
            $info = $pembaca->listWorksheetInfo($file->path())[0];
            if ($info['totalRows'] > 500 || $info['totalColumns'] > 60) {
                self::gagal('Gunakan format Excel dari menu ini, dengan satu bulan dalam satu berkas.');
            }
            $buku = $pembaca->setLoadSheetsOnly([$info['worksheetName']])->load($file->path());
            $isi = $buku->getSheet(0)->toArray(null, false, false);
            $buku->disconnectWorksheets();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            self::gagal('Berkas tidak dapat dibaca. Unduh formatnya lebih dulu, lalu isi berkas itu.');
        }

        $isi = array_map(fn (array $baris): array => array_map(fn (mixed $sel): string => trim((string) $sel), $baris), $isi);
        $kepala = array_find_key($isi, fn (array $baris): bool => in_array(self::JUDUL_NAMA, $baris, true));
        if ($kepala === null) {
            self::gagal('Kolom "'.self::JUDUL_NAMA.'" tidak ditemukan. Gunakan format Excel dari menu ini.');
        }
        self::cocokkan($isi, 'Pos', $pos, 'pos '.$pos);
        self::cocokkan($isi, 'Bulan', $bulan->format('Y-m'), 'bulan '.$bulan->locale('id')->translatedFormat('F Y'));

        $kolomNama = array_search(self::JUDUL_NAMA, $isi[$kepala], true);
        $kolomTanggal = array_filter($isi[$kepala], fn (string $judul): bool => ctype_digit($judul) && $judul >= 1 && $judul <= $bulan->daysInMonth);
        $hasil = [];
        foreach (array_slice($isi, $kepala + 1, null, true) as $n => $baris) {
            $nama = $baris[$kolomNama];
            if (str_starts_with($nama, self::PENUTUP)) {
                break;
            }
            $pola = str_repeat(JadwalJaga::KOSONG, $bulan->daysInMonth);
            foreach ($kolomTanggal as $kolom => $tanggal) {
                $kode = strtoupper($baris[$kolom]);
                if ($kode === '' || $kode === JadwalJaga::KOSONG) {
                    continue;
                }
                if (! isset(JadwalJaga::KODE[$kode])) {
                    self::gagal('Baris '.($n + 1).' tanggal '.$tanggal.' berisi "'.mb_strimwidth($kode, 0, 20, '…').'". Isi dengan P, S, M atau L.');
                }
                $pola[(int) $tanggal - 1] = $kode;
            }
            if ($nama === '' && trim($pola, JadwalJaga::KOSONG) === '') {
                continue;
            }
            if ($nama === '') {
                self::gagal('Baris '.($n + 1).' belum mempunyai nama petugas.');
            }
            $hasil[] = compact('nama', 'pola');
        }
        if (! $hasil) {
            self::gagal('Berkas ini belum berisi nama petugas.');
        }

        return $hasil;
    }

    /** Berkas pos atau bulan lain ditolak agar jadwal yang salah tidak terpasang. */
    private static function cocokkan(array $isi, string $label, string $harus, string $sebutan): void
    {
        $baris = array_find($isi, fn (array $baris): bool => $baris[0] === $label);
        if ($baris && ($baris[1] ?? '') !== $harus) {
            self::gagal('Berkas ini untuk "'.mb_strimwidth($baris[1] ?? '', 0, 60, '…').'", sedangkan yang sedang dibuka adalah '.$sebutan.'.');
        }
    }

    private static function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }
}
