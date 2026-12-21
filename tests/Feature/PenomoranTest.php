<?php

use App\Domain\Master\Penomoran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

it('menomori permintaan paralel dari tiga proses tanpa nomor ganda atau hilang', function () {
    $berkas = tempnam(sys_get_temp_dir(), 'tnt');
    $proses = [];

    try {
        // Satu file SQLite privat untuk skenario ini. Semua proses memakai koneksi masing-masing.
        $db = new PDO('sqlite:'.$berkas);
        $db->exec('CREATE TABLE format_nomor (jenis TEXT UNIQUE, prefix TEXT, format TEXT)');
        $db->exec('CREATE TABLE penomoran (
            id INTEGER PRIMARY KEY, jenis TEXT NOT NULL, periode TEXT NOT NULL, nomor_terakhir INTEGER,
            prefix TEXT, format TEXT, created_at TEXT, updated_at TEXT, UNIQUE (jenis, periode)
        )');
        $db->exec('CREATE TABLE peserta (pid INTEGER PRIMARY KEY)');

        $jumlahProses = 3;
        $perProses = 20;
        for ($i = 0; $i < $jumlahProses; $i++) {
            $anak = new Process([
                PHP_BINARY, base_path('tests/Support/ambil-nomor.php'),
                $berkas, (string) $jumlahProses, (string) $perProses,
            ], base_path());
            $anak->setTimeout(45);
            $anak->start();
            $proses[] = $anak;
        }

        $nomor = [];
        foreach ($proses as $anak) {
            if ($anak->wait() !== 0) {
                throw new ProcessFailedException($anak);
            }
            array_push($nomor, ...json_decode($anak->getOutput(), true, flags: JSON_THROW_ON_ERROR));
        }

        sort($nomor);
        $total = $jumlahProses * $perProses;
        expect((int) $db->query('SELECT COUNT(*) FROM peserta')->fetchColumn())->toBe($jumlahProses)
            ->and($nomor)->toBe(array_map(fn ($n) => sprintf('L-%03d', $n), range(1, $total)))
            ->and((int) $db->query('SELECT COUNT(*) FROM penomoran')->fetchColumn())->toBe(1)
            ->and((int) $db->query("SELECT nomor_terakhir FROM penomoran WHERE jenis='antrian/L' AND periode='2026-12-21'")->fetchColumn())->toBe($total);
    } finally {
        foreach ($proses as $anak) {
            if ($anak->isRunning()) {
                $anak->stop();
            }
        }
        unset($db);
        if ($berkas !== false && is_file($berkas)) {
            unlink($berkas);
        }
    }
});

it('memisahkan awalan per layanan dan mereset nomor harian tepat tengah malam WITA', function () {
    $nomor = app(Penomoran::class);
    $this->travelTo(Carbon::parse('2026-12-21 15:59:59', 'UTC'));
    expect($nomor->buat('antrian', 'L'))->toBe('L-001')
        ->and($nomor->buat('antrian', 'I'))->toBe('I-001')
        ->and($nomor->buat('antrian', 'L'))->toBe('L-002')
        ->and($nomor->buat('kunjungan'))->toBe('KJ-261221-001')
        ->and($nomor->buat('kunjungan'))->toBe('KJ-261221-002')
        ->and($nomor->buat('tiket'))->toBe('TK-0001')
        ->and($nomor->buat('legalisir'))->toBe('001/LGL/PKK/XII/2026');

    $this->travelTo(Carbon::parse('2026-12-21 16:00:00', 'UTC'));
    expect($nomor->buat('antrian', 'L'))->toBe('L-001')
        ->and($nomor->buat('kunjungan'))->toBe('KJ-261222-001')
        ->and($nomor->buat('tiket'))->toBe('TK-0002')
        ->and($nomor->buat('legalisir'))->toBe('002/LGL/PKK/XII/2026');

    $this->travelTo(Carbon::parse('2026-12-31 16:00:00', 'UTC'));
    expect($nomor->buat('legalisir'))->toBe('001/LGL/PKK/I/2027')
        ->and($nomor->buat('tiket'))->toBe('TK-0003');
});

it('menerapkan format tersimpan dan mempertahankan semua digit di atas 999', function () {
    $this->travelTo(Carbon::parse('2026-03-10 01:00:00', 'UTC'));
    DB::table('format_nomor')->insert([
        'jenis' => 'booking', 'prefix' => 'JANJI', 'format' => '{prefix}/{no}/{bulan_romawi}/{tahun}',
    ]);
    $nomor = app(Penomoran::class);
    expect($nomor->buat('booking'))->toBe('JANJI/001/III/2026');
    DB::table('penomoran')->where('jenis', 'booking')->update(['nomor_terakhir' => 999]);
    expect($nomor->buat('booking'))->toBe('JANJI/1000/III/2026');
});
