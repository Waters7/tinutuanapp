<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 28)->setTime(10, 0));
    $this->datang = function (string $waktu, bool $online = false, ?int $layanan = 1, ?string $nama = null): int {
        static $urut = 0;
        $urut++;
        $pengunjung = DB::table('pengunjung')->insertGetId(['kategori' => 'tamu', 'nama' => $nama ?? 'Orang '.$urut]);
        $booking = $online ? DB::table('booking')->insertGetId([
            'kode' => 'BK-'.$urut, 'pengunjung_id' => $pengunjung, 'jenis_layanan_id' => $layanan, 'keperluan' => 'Urusan',
            'jadwal_usulan' => $waktu, 'status' => 'hadir', 'created_at' => $waktu,
        ]) : null;
        $id = DB::table('kunjungan')->insertGetId(['kode' => 'KJ-'.$urut, 'pengunjung_id' => $pengunjung, 'booking_id' => $booking, 'keperluan' => 'Urusan', 'waktu_masuk' => $waktu]);
        if ($layanan) {
            DB::table('antrian')->insert(['kunjungan_id' => $id, 'jenis_layanan_id' => $layanan, 'loket_id' => $layanan, 'tanggal' => substr($waktu, 0, 10), 'nomor' => $urut,
                'kode_tampil' => 'L-'.$urut, 'dari_booking' => $online, 'created_at' => $waktu, 'mulai_layan' => date('Y-m-d H:i:s', strtotime($waktu) + 600)]);
        }

        return $id;
    };
});

it('menghitung kunjungan online dan onsite per layanan menurut waktu WITA', function (): void {
    ($this->datang)('2026-12-28 01:00:00', online: true);
    $alih = ($this->datang)('2026-12-28 01:10:00', online: true);
    ($this->datang)('2026-12-28 02:00:00');
    ($this->datang)('2026-12-28 02:30:00', layanan: null);
    ($this->datang)('2026-12-27 15:59:59');
    ($this->datang)('2026-12-27 01:00:00');
    DB::table('antrian')->insert(['kunjungan_id' => $alih, 'jenis_layanan_id' => 3, 'loket_id' => 3, 'tanggal' => '2026-12-28', 'nomor' => 1, 'kode_tampil' => 'U-1', 'created_at' => '2026-12-28 01:30:00']);
    $this->actingAs(User::role('ketua_tim')->firstOrFail());

    $halaman = $this->get(route('eksekutif', ['periode' => 'harian', 'tanggal' => '2026-12-28']))->assertOk();

    $halaman->assertViewHas('jumlah', ['online' => 2, 'onsite' => 2, 'total' => 4])->assertViewHas('lalu', 1)->assertViewHas('tunggu', 10.0);
    $loket = collect($halaman->viewData('loket'))->keyBy('nama')->map(fn (array $l): array => [$l['online'], $l['onsite'], $l['total']]);
    expect($loket->all())->toBe(['Legalisir' => [2, 1, 3], 'Ijazah' => [0, 0, 0], 'Umum' => [1, 0, 1], 'Bertemu pegawai dan tamu lain' => [0, 1, 1]]);
    $jam = collect($halaman->viewData('grafik'))->keyBy('label');
    expect($jam['09']['online'])->toBe(2)->and($jam['10']['onsite'])->toBe(2)->and($jam->sum('total'))->toBe(4);
    $booking = collect($halaman->viewData('modul'))->firstWhere('nama', 'Booking');
    expect($booking)->masuk->toBe(2)->selesai->toBe(2)->berjalan->toBe(0);
});

it('memuat setiap periode dan mengunduhnya sebagai Excel', function (string $periode): void {
    ($this->datang)('2026-12-28 01:00:00');
    $this->actingAs(User::role('super_admin')->firstOrFail());

    $this->get(route('eksekutif', compact('periode')))->assertOk()->assertSee('Semua layanan')->assertSee('Akses CCTV');
    $this->get(route('eksekutif', compact('periode') + ['format' => 'xlsx']))->assertOk()->assertDownload("eksekutif-$periode-2026-12-28.xlsx");
})->with(['harian', 'bulanan', 'tahunan']);

it('menyembunyikan kelompok kecil dari pimpinan tanpa dapat dihitung balik', function (): void {
    foreach (range(1, 8) as $ke) {
        ($this->datang)('2026-12-21 01:00:00');
        ($this->datang)('2026-12-22 01:00:00', layanan: 3);
    }
    foreach (range(1, 2) as $ke) {
        ($this->datang)('2026-12-23 01:00:00', online: true, layanan: 2);
    }
    $this->actingAs(User::role('pimpinan')->firstOrFail());

    $halaman = $this->get(route('eksekutif', ['periode' => 'bulanan', 'tanggal' => '2026-12-28']))->assertOk();

    $halaman->assertViewHas('jumlah', ['online' => null, 'onsite' => null, 'total' => 18]);
    foreach (['loket', 'grafik'] as $bagian) {
        $baris = collect($halaman->viewData($bagian));
        expect($baris->whereNotNull('online'))->toBeEmpty()->and($baris->whereNull('total')->count())->toBe(2);
    }
});

it('menghitung satu orang yang datang berulang sebagai kelompok kecil', function (): void {
    foreach (range(1, 6) as $ke) {
        ($this->datang)('2026-12-28 01:00:00', nama: 'Orang yang sama');
    }

    $this->actingAs(User::role('pimpinan')->firstOrFail())->get(route('eksekutif'))->assertOk()
        ->assertViewHas('jumlah', ['online' => null, 'onsite' => null, 'total' => null]);
});
