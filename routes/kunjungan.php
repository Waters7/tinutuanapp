<?php

use App\Domain\Kalender\Agenda;
use App\Domain\Kunjungan\FormKunjungan;
use App\Domain\Kunjungan\Janji;
use App\Domain\Kunjungan\Kunjungan;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Kunjungan\PanelKunjungan;
use App\Domain\Kunjungan\Rekap;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

RateLimiter::for('kiosk-kunjungan', fn (Request $r) => Limit::perMinute(30)->by($r->session()->getId()));
RateLimiter::for('kiosk-nim', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
RateLimiter::for('display-publik', fn (Request $r) => Limit::perMinute(120)->by($r->session()->getId()));
RateLimiter::for('booking-publik', fn (Request $r) => Limit::perHour(5)->by($r->ip()));

Route::middleware('throttle:kiosk-kunjungan')->prefix('kiosk')->group(function () {
    Route::get('/', function () {
        if (! request()->boolean('ringkas')) {
            session()->forget('kunjungan_terakhir');
        }
        session(['mode_kiosk' => true]);

        return view('kunjungan.kiosk', Layanan::status());
    });
    Route::get('/daftar/{kategori}', function (string $kategori) {
        abort_unless(isset(FormKunjungan::KATEGORI[$kategori]), 404);

        return view('kunjungan.daftar', [
            'kategori' => $kategori, 'jenis' => DB::table('jenis_layanan')->orderBy('id')->get(),
            'pegawai' => DB::table('pegawai')->where('aktif', 1)->orderBy('nama')->get(['nama', 'id', 'jabatan']),
            'vip' => false,
        ]);
    });
    Route::get('/nim', function (Request $r) {
        $r->validate(['nim' => 'required|string|max:30|min:4']);
        $s = lulusan($r->nim);

        return response()->json(['nama' => $s?->nama, 'prodi' => $s?->prodi_kode])->header('Cache-Control', 'no-store');
    })->middleware('throttle:kiosk-nim');
    Route::post('/kunjungan', function (FormKunjungan $r) {
        $data = $r->validated();
        if ($r->hasFile('foto')) {
            $data['foto_path'] = unggah($r->file('foto'), 'kunjungan');
        }
        $k = Layanan::kunjungi($data);
        session(['mode_kiosk' => true, 'kunjungan_terakhir' => $k->kode]);

        return redirect('/kiosk/kunjungan/'.$k->kode);
    });
    Route::get('/kunjungan/{kode}', function (string $kode) {
        abort_unless(session('kunjungan_terakhir') === $kode, 404);
        $k = Kunjungan::where('kode', $kode)->firstOrFail();

        return response()->view('kunjungan.hasil', Layanan::posisi($k) + [
            'orang' => DB::table('pengunjung')->find($k->pengunjung_id, ['nama', 'kategori']),
        ])->header('Cache-Control', 'no-store');
    });
    Route::get('/booking', fn () => view('kunjungan.pindai'));
    Route::post('/booking', function (Request $r) {
        $r->validate(['kode' => 'required|string|max:60']);
        $k = Janji::hadir(strtoupper($r->kode));
        session(['mode_kiosk' => true, 'kunjungan_terakhir' => $k->kode]);

        return redirect('/kiosk/kunjungan/'.$k->kode);
    });
});

Route::get('/antrian/cek', function (Request $r) {
    $r->validate(['kode' => 'nullable|string|max:60']);
    $k = $r->filled('kode') ? Kunjungan::where('kode', strtoupper($r->kode))->first() : null;
    $data = $k ? Layanan::posisi($k) : ['kunjungan' => null];

    return view($r->boolean('ringkas') && $k ? 'kunjungan.posisi' : 'kunjungan.cek', $data);
})->middleware('throttle:90,1');
Route::post('/antrian/ulang', function (Request $r) {
    $r->validate(['kode' => 'required|string|max:60', 'nomor' => 'required|integer']);
    Layanan::ulang($r->kode, $r->integer('nomor'));

    return redirect('/antrian/cek?kode='.urlencode($r->kode))->with('pesan', 'Nomor baru berhasil diambil.');
})->middleware('throttle:10,1');
Route::post('/antrian/survei', function (Request $r) {
    $r->validate(['kode' => 'required|string|max:60', 'nilai' => 'required|integer|between:1,5', 'komentar' => 'nullable|string|max:255']);
    $k = Kunjungan::where('kode', $r->kode)->firstOrFail();
    $ada = DB::table('antrian')->where('kunjungan_id', $k->id)->where('status', '!=', 'selesai')->exists();
    abort_if($ada && ! $k->waktu_keluar, 422);
    DB::table('survei_kepuasan')->insertOrIgnore([
        'kunjungan_id' => $k->id, 'nilai' => $r->nilai, 'komentar' => $r->komentar, 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
    ]);

    return back()->with('pesan', 'Terima kasih atas penilaian Anda.');
})->middleware('throttle:10,1');

Route::get('/booking', function () {
    $tujuan = DB::table('pegawai')->where('aktif', 1)->orderBy('nama')->get(['id', 'nama', 'jabatan']);

    return view('kunjungan.booking', compact('tujuan'));
});
Route::get('/booking/jadwal/{pegawai}', function (int $pegawai) {
    $awal = now('Asia/Makassar')->toImmutable();
    $penuh = Janji::jadwal($pegawai)->whereRaw('coalesce(jadwal_final,jadwal_usulan) >= ?', [$awal->utc()->toDateTimeString()])
        ->get()->map(fn ($b) => Layanan::waktu($b->jadwal_final ?? $b->jadwal_usulan, 'Y-m-d\TH:i'));
    $hari = [];
    for ($d = $awal; count($hari) < 10; $d = $d->addDay()) {
        if ($d->isWeekend()) {
            continue;
        }
        $tgl = $d->toDateString();
        $libur = Agenda::libur($tgl);
        $jam = [];
        foreach (Janji::JAM as $j) {
            $slot = $tgl.'T'.$j;
            $jam[$j] = ! $libur && $slot > $awal->format('Y-m-d\TH:i') && ! $penuh->contains($slot);
        }
        $hari[] = ['tanggal' => $tgl, 'label' => $d->locale('id')->translatedFormat('D, j M'), 'jam' => $jam];
    }

    return $hari;
})->middleware('throttle:40,1');
Route::post('/booking', function (FormKunjungan $r) {
    return redirect('/booking/status?kode='.urlencode(Janji::buat($r->validated())));
})->middleware('throttle:booking-publik');
Route::get('/booking/status', function (Request $r) {
    $r->validate(['kode' => 'nullable|string|max:60']);
    $booking = $r->filled('kode') ? DB::table('booking')->where('kode', strtoupper($r->kode))->whereNull('deleted_at')->first() : null;

    return view('kunjungan.status', compact('booking'));
})->middleware('throttle:25,1');

Route::middleware('throttle:display-publik')->group(function () {
    Route::get('/display', [PanelKunjungan::class, 'display']);
    Route::get('/display/status', [PanelKunjungan::class, 'status']);
});

Route::prefix('panel')->middleware('auth')->group(function () {
    Route::middleware('role:petugas_loket|super_admin')->group(function () {
        Route::get('/loket', [PanelKunjungan::class, 'loket']);
        Route::post('/loket', [PanelKunjungan::class, 'panggil']);
    });
    Route::get('/booking', [PanelKunjungan::class, 'booking'])->middleware('role:admin_layanan|super_admin|pegawai');
    Route::post('/booking/{id}', function (Request $r, int $id) {
        $data = $r->validate([
            'status' => 'required|in:disetujui,dijadwalkan_ulang,ditolak',
            'alasan' => 'nullable|required_if:status,ditolak,dijadwalkan_ulang|string|max:255',
            'jadwal_final' => 'nullable|required_if:status,dijadwalkan_ulang|date_format:Y-m-d\TH:i',
        ]);
        Janji::putuskan($id, $data);

        return back()->with('pesan', 'Status booking diperbarui.');
    })->middleware('role:admin_layanan|super_admin');
    Route::get('/kunjungan', [PanelKunjungan::class, 'kunjungan'])->middleware('role:admin_layanan|super_admin|resepsionis');
    Route::middleware('role:super_admin|resepsionis')->group(function () {
        Route::get('/kunjungan/vip', fn () => view('kunjungan.daftar', [
            'pegawai' => DB::table('pegawai')->where('aktif', 1)->get(['id', 'nama', 'jabatan']),
            'kategori' => 'tamu', 'vip' => true,
        ]));
        Route::post('/kunjungan/vip', function (FormKunjungan $r) {
            $data = $r->validated();
            $data['foto_path'] = unggah($r->file('foto'), 'kunjungan');
            $k = Layanan::kunjungi($data, true);

            return redirect('/panel/kunjungan')->with('pesan', 'Tamu VIP tercatat. Kode '.$k->kode);
        });
    });
    Route::get('/laporan', Rekap::class)->middleware('role:admin_layanan|super_admin|pimpinan')->name('laporan');
});
