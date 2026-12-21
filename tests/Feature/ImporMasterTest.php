<?php

use App\Domain\Master\ImporMaster;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Penulis;

function contohTerisi(string $jenis, array $baris): UploadedFile
{
    $response = ImporMaster::contoh($jenis);
    ob_start();
    $response->sendContent();
    $file = UploadedFile::fake()->createWithContent('uji.xlsx', ob_get_clean());
    $buku = (new Xlsx)->load($file->path());
    $lembar = $buku->getActiveSheet();
    $kolom = array_flip($lembar->toArray()[0]);
    foreach ($baris as $i => $data) {
        foreach ($data as $k => $v) {
            $lembar->setCellValueExplicit([($kolom[$k] ?? count($kolom)) + 1, $i + 2], $v, DataType::TYPE_STRING);
        }
    }
    (new Penulis($buku))->save($file->path());
    $buku->disconnectWorksheets();

    return $file;
}

it('memuat empat contoh XLSX, mempertahankan NIP dan NIM sebagai teks serta menjaga nomor manual', function () {
    $baris = [
        'unit_kerja' => ['kode' => 'KEP', 'nama' => 'Keperawatan', 'jenis' => 'jurusan'],
        'prodi' => ['kode' => 'D3KEP', 'nama' => 'D-III Keperawatan', 'jurusan_kode' => 'KEP'],
        'pegawai' => ['nip' => '001234567890123456', 'nama' => 'Uji Pegawai', 'unit_kerja_kode' => 'KEP', 'aktif' => '0', 'is_security' => '1'],
        'mahasiswa_alumni' => ['nim' => '001234', 'nama' => 'Uji Alumni', 'prodi_kode' => 'D3KEP', 'nomor_ijazah' => 'ASLI', 'status' => 'lulus', 'tahun_lulus' => '2026'],
    ];
    foreach ($baris as $jenis => $data) {
        expect(ImporMaster::impor($jenis, contohTerisi($jenis, [$data])))->toBe(1);
    }
    $unit = DB::table('unit_kerja')->where('kode', 'KEP')->value('id');
    $this->assertDatabaseHas('pegawai', ['nip' => '001234567890123456', 'unit_kerja_id' => $unit, 'aktif' => 0, 'is_security' => 1]);
    $ganti = [['nim' => '001234', 'nama' => 'Nama Baru', 'nomor_ijazah' => 'PENGGANTI']];
    ImporMaster::impor('mahasiswa_alumni', contohTerisi('mahasiswa_alumni', $ganti));
    $this->assertDatabaseHas('mahasiswa_alumni', ['nim' => '001234', 'nama' => 'Nama Baru', 'sumber_nomor_ijazah' => 'manual', 'nomor_ijazah' => 'ASLI', 'status' => 'lulus']);
    $this->assertDatabaseCount('mahasiswa_alumni', 1);
});

it('menolak kolom tak dikenal, NIP berulang dan unit yang belum ada tanpa impor sebagian', function () {
    $data = ['nip' => '0001', 'nama' => 'Uji'];
    foreach ([[$data, $data], [$data, ['nip' => '0002', 'nama' => 'Lain', 'unit_kerja_kode' => 'XXXXX']]] as $baris) {
        $file = contohTerisi('pegawai', $baris);
        expect(fn () => ImporMaster::impor('pegawai', $file))->toThrow(ValidationException::class);
        $this->assertDatabaseCount('pegawai', 0);
    }
    $file = contohTerisi('pegawai', [$data]);
    $buku = (new Xlsx)->load($file->path());
    $buku->getActiveSheet()->setCellValue('C1', 'rahasia');
    (new Penulis($buku))->save($file->path());
    expect(fn () => ImporMaster::impor('pegawai', $file))->toThrow(ValidationException::class);
});
