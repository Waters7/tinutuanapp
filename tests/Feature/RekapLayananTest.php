<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 24)->startOfDay());
});

it('mengarahkan pengunjung tanpa sesi dari laporan ke halaman masuk', function (): void {
    $this->get(route('laporan'))->assertRedirect(route('login'));
});

it('menolak laporan di luar hak akses termasuk unduhan langsung', function (string $peran, string $modul, string $format): void {
    $user = User::role($peran)->firstOrFail();

    $response = $this->actingAs($user)->get(route('laporan', compact('modul', 'format')));

    $response->assertForbidden();
})->with([
    'pegawai tanpa izin laporan' => ['pegawai', 'ringkasan', 'xlsx'],
    'admin layanan meminta laporan keamanan' => ['admin_layanan', 'keamanan', 'pdf'],
    'admin layanan meminta laporan aset' => ['admin_layanan', 'peminjaman', 'xlsx'],
]);

it('menolak nama modul yang tidak dikenal', function (): void {
    $user = User::role('super_admin')->firstOrFail();

    $response = $this->actingAs($user)->getJson(route('laporan', ['modul' => 'users']));

    $response->assertUnprocessable()->assertJsonValidationErrors('modul');
});

it('menghitung status menurut batas hari WITA dan tanggal surat tanpa mencantumkan isi surat', function (): void {
    $user = User::role('admin_layanan')->firstOrFail();
    foreach (['2026-12-23 15:59:59', '2026-12-23 16:00:00', '2026-12-24 15:59:59', '2026-12-24 16:00:00', '2026-12-24 02:00:00'] as $index => $tanggal) {
        DB::table('tiket')->insert([
            'kode' => 'T-'.$index, 'jenis' => 'lainnya', 'pemohon_id' => $user->id,
            'rincian' => 'Rincian rahasia', 'tenggat' => '2026-12-27', 'created_at' => $tanggal,
            'deleted_at' => $index === 4 ? now() : null,
        ]);
    }
    DB::table('surat_masuk')->insert([
        'nomor_agenda' => 'IN-01', 'nomor_surat' => '101', 'asal' => 'Unit A', 'perihal' => 'Perihal rahasia',
        'tanggal_surat' => '2026-12-17', 'tanggal_terima' => '2026-12-24',
    ]);
    DB::table('surat_keluar')->insert([
        'nomor_surat' => '102', 'kode_klasifikasi' => 'TU', 'tujuan' => 'Unit B', 'perihal' => 'Jawaban rahasia',
        'penandatangan' => 'Direktur', 'tanggal_surat' => '2026-12-24',
    ]);

    $response = $this->actingAs($user)->get(route('laporan', ['modul' => 'ringkasan']));

    $response->assertOk()->assertViewHas('baris', [
        ['Surat', 'Masuk', 'Tanggal terima', 1],
        ['Surat', 'Keluar', 'Tanggal surat', 1],
        ['Tiket pegawai', 'Belum', 'Tanggal pengajuan', 2],
    ])->assertDontSee('rahasia')->assertDontSee('Peminjaman dan sewa')->assertDontSee('Keamanan');
});

it('memisahkan status tiket yang mencapai lima pemohon dari permintaan berulang satu pemohon di Excel', function (): void {
    $user = User::role('pimpinan')->firstOrFail();
    $pemohon = User::orderBy('id')->limit(5)->pluck('id');
    foreach ($pemohon as $id) {
        foreach (['belum' => $user->id, 'selesai' => $id] as $status => $pemohonId) {
            DB::table('tiket')->insert([
                'kode' => 'T-'.$status.'-'.$id, 'jenis' => 'lainnya', 'pemohon_id' => $pemohonId,
                'rincian' => 'Jadwal pribadi', 'tenggat' => '2026-12-27', 'created_at' => now(), 'status' => $status,
            ]);
        }
    }

    $response = $this->actingAs($user)->get(route('laporan', ['modul' => 'tiket', 'format' => 'xlsx']));

    $response->assertOk()->assertDownload('tiket-2026-12-24.xlsx');
    $berkas = $response->baseResponse->getFile()->getPathname();
    try {
        $sheet = IOFactory::load($berkas)->getActiveSheet();

        expect($sheet->toArray(null, false, false))->toBe([
            ['Layanan', 'Status / arah', 'Acuan periode', 'Jumlah'],
            ['Tiket pegawai', 'Selesai', 'Tanggal pengajuan', 5],
        ]);
    } finally {
        unlink($berkas);
    }
});

it('menyembunyikan lima kunjungan dengan NIM yang sama pada rekap pimpinan', function (string $modul): void {
    $user = User::role('pimpinan')->firstOrFail();
    foreach (range(1, 5) as $nomor) {
        $id = DB::table('pengunjung')->insertGetId(['kategori' => 'alumni', 'nama' => 'Pengunjung '.$nomor, 'nim' => '2020001']);
        DB::table('kunjungan')->insert([
            'kode' => 'K-'.$nomor, 'pengunjung_id' => $id, 'keperluan' => 'Rapat terbatas', 'waktu_masuk' => now(),
        ]);
    }

    $response = $this->actingAs($user)->get(route('laporan', ['modul' => $modul, 'kelompok' => 'keperluan']));

    $response->assertOk()->assertDontSee('Rapat terbatas')->assertViewHas('jumlah', 0);
})->with(['kunjungan', 'ringkasan']);

it('melindungi angka kunjungan berulang di dasbor pimpinan', function (): void {
    $user = User::role('pimpinan')->firstOrFail();
    foreach (range(1, 5) as $nomor) {
        $id = DB::table('pengunjung')->insertGetId(['kategori' => 'tamu', 'nama' => 'Tamu yang sama']);
        DB::table('kunjungan')->insert([
            'kode' => 'TAMU-'.$nomor, 'pengunjung_id' => $id, 'keperluan' => 'Rapat', 'waktu_masuk' => now(),
        ]);
    }

    $response = $this->actingAs($user)->get('/panel');

    $response->assertOk()->assertViewHas('kartu', fn (array $kartu): bool => $kartu[0][1] === '< 5');
});

it('mengunduh PDF rekap bulanan semua layanan sebagai super admin', function (): void {
    $user = User::role('super_admin')->firstOrFail();

    $response = $this->actingAs($user)->get(route('laporan', ['modul' => 'ringkasan', 'periode' => 'bulanan', 'format' => 'pdf']));

    $response->assertOk()->assertDownload('ringkasan-2026-12-24.pdf')->assertHeader('Content-Type', 'application/pdf');
});
