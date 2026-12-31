<?php

use App\Domain\Kunjungan\FormKunjungan;
use App\Domain\Kunjungan\Janji;
use App\Domain\Kunjungan\Kunjungan;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Kunjungan\PanelKunjungan;
use App\Domain\Kunjungan\PusatInformasi;
use App\Domain\Kunjungan\Rekap;
use App\Domain\Kunjungan\Survei;
use App\Domain\Laporan\DashboardEksekutif;
use App\Domain\Master\Pegawai;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

RateLimiter::for('kiosk-kunjungan', fn (Request $r) => Limit::perMinute(30)->by($r->session()->getId()));
RateLimiter::for('kiosk-nim', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
RateLimiter::for('display-publik', fn (Request $r) => Limit::perMinute(120)->by($r->session()->getId()));
RateLimiter::for('cek-antrian', fn (Request $r) => [
    Limit::perMinute(90)->by('sesi:'.$r->session()->getId()),
    Limit::perMinute(1200)->by('ip:'.$r->ip()),
]);
RateLimiter::for('booking-publik', fn (Request $r) => [
    Limit::perHour(5)->by('sesi:'.$r->session()->getId()),
    Limit::perHour(60)->by('ip:'.$r->ip()),
]);
RateLimiter::for('cctv-publik', fn (Request $r) => [
    Limit::perHour(5)->by('sesi:'.$r->session()->getId()),
    Limit::perHour(60)->by('ip:'.$r->ip()),
]);
RateLimiter::for('bantuan-publik', fn (Request $r) => [
    Limit::perHour(10)->by('sesi:'.$r->session()->getId()),
    Limit::perHour(100)->by('ip:'.$r->ip()),
]);
RateLimiter::for('masuk-security', fn (Request $r) => [
    Limit::perMinute(6)->by('sesi:'.$r->session()->getId()),
    Limit::perMinute(30)->by('ip:'.$r->ip()),
]);
RateLimiter::for('survei-publik', fn (Request $r) => [
    Limit::perMinute(10)->by('sesi:'.$r->session()->getId()),
    Limit::perMinute(60)->by('ip:'.$r->ip()),
]);
RateLimiter::for('jadwal-booking', fn (Request $r) => [
    Limit::perMinute(40)->by('sesi:'.$r->session()->getId()),
    Limit::perMinute(600)->by('ip:'.$r->ip()),
]);
RateLimiter::for('saran-pegawai', fn (Request $r) => [
    Limit::perMinute(60)->by('sesi:'.$r->session()->getId()),
    Limit::perMinute(600)->by('ip:'.$r->ip()),
]);
RateLimiter::for('status-booking', fn (Request $r) => [
    Limit::perMinute(40)->by('sesi:'.$r->session()->getId()),
    Limit::perMinute(1200)->by('ip:'.$r->ip()),
]);

Route::middleware(['throttle:kiosk-kunjungan', 'perangkat'])->prefix('kiosk')->group(function () {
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
            'vip' => false,
        ]);
    });
    Route::get('/nim', function (Request $r) {
        $r->validate(['nim' => 'required|string|max:30|min:4']);
        $s = lulusan($r->nim);

        return response()->json(['nama' => $s?->nama, 'prodi' => $s?->prodi])->header('Cache-Control', 'no-store');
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
        if (session('kunjungan_terakhir') !== $kode) {
            return redirect('/kiosk');
        }
        $k = Kunjungan::where('kode', $kode)->firstOrFail();

        return response()->view('kunjungan.hasil', Layanan::posisi($k) + [
            'orang' => DB::table('pengunjung')->find($k->pengunjung_id, ['nama', 'kategori']),
            'tujuan' => $k->tujuan_lain ?? DB::table('pegawai')->where('id', $k->pegawai_tujuan_id)->value('nama'),
        ])->header('Cache-Control', 'no-store');
    });
    Route::get('/disetujui', fn (Request $r) => response()->view('kunjungan.disetujui', Janji::disetujui($r->query('waktu') === 'mendatang'))
        ->header('Cache-Control', 'no-store'))->name('kiosk.disetujui');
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
})->middleware('throttle:cek-antrian');
Route::post('/antrian/ulang', function (Request $r) {
    $r->validate(['kode' => 'required|string|max:60', 'nomor' => 'required|integer']);
    Layanan::ulang($r->kode, $r->integer('nomor'));

    return redirect('/antrian/cek?kode='.urlencode($r->kode))->with('pesan', 'Nomor baru berhasil diambil.');
})->middleware('throttle:10,1,ulang-antrian');
Route::get('/survei', [Survei::class, 'form'])->name('survei');
Route::post('/survei', [Survei::class, 'kirim'])->middleware('throttle:survei-publik')->name('survei.kirim');

/** Dipakai isian "Bertemu siapa" pada buku tamu dan booking. NIP dan nomor HP pegawai tidak ikut dikirim. */
Route::get('/saran/pegawai', function (Request $r) {
    $data = $r->validate(['q' => 'required|string|min:3|max:100']);
    $pegawai = Pegawai::urutkan(Pegawai::with('unitKerja:id,nama')->where('aktif', true)->cari($data['q'])->get())->take(6);

    return response()->json($pegawai->map(fn (Pegawai $p): array => ['nama' => $p->nama, 'keterangan' => $p->keterangan()]))->header('Cache-Control', 'no-store');
})->middleware('throttle:saran-pegawai')->name('saran.pegawai');

Route::get('/booking', fn () => view('kunjungan.booking', [
    'layanan' => Janji::layanan()->orderBy('id')->get(['id', 'nama']),
]))->name('booking.form');
Route::get('/booking/jadwal', function (Request $r) {
    $data = $r->validate(['tanggal' => 'sometimes|required|date_format:Y-m-d']);

    return response()->json(Janji::ketersediaan(null, tanggal: $data['tanggal'] ?? null))->header('Cache-Control', 'no-store');
})->middleware('throttle:jadwal-booking')->name('booking.jadwal.umum');
Route::get('/booking/jadwal/{pegawai}', function (Request $r, int $pegawai) {
    $data = $r->validate(['tanggal' => 'sometimes|required|date_format:Y-m-d']);

    return response()->json(Janji::ketersediaan('pegawai_tujuan_id', $pegawai, $data['tanggal'] ?? null))->header('Cache-Control', 'no-store');
})->whereNumber('pegawai')->middleware('throttle:jadwal-booking')->name('booking.jadwal');
Route::get('/booking/jadwal/layanan/{jenis}', function (Request $r, int $jenis) {
    $data = $r->validate(['tanggal' => 'sometimes|required|date_format:Y-m-d']);

    return response()->json(Janji::ketersediaan('jenis_layanan_id', $jenis, $data['tanggal'] ?? null))->header('Cache-Control', 'no-store');
})->whereNumber('jenis')->middleware('throttle:jadwal-booking')->name('booking.jadwal.layanan');
Route::post('/booking', function (FormKunjungan $r) {
    return redirect()->route('booking.status', ['kode' => Janji::buat($r->validated())]);
})->middleware('throttle:booking-publik')->name('booking.kirim');
Route::get('/booking/status', function (Request $r) {
    $r->validate(['kode' => 'nullable|string|max:60']);
    $booking = $r->filled('kode') ? DB::table('booking as b')->leftJoin('pegawai as p', 'p.id', '=', 'b.pegawai_tujuan_id')
        ->leftJoin('jenis_layanan as j', 'j.id', '=', 'b.jenis_layanan_id')
        ->leftJoin('unit_kerja as u', 'u.id', '=', 'p.unit_kerja_id')
        ->where('b.kode', strtoupper($r->kode))->whereNull('b.deleted_at')
        ->first(['b.kode', 'b.status', 'b.alasan', 'b.jadwal_usulan', 'b.jadwal_final', 'b.id', 'p.nama', 'p.jabatan', 'u.nama as unit', 'j.nama as layanan', 'b.tujuan_lain']) : null;
    if ($r->boolean('ringkas')) {
        return response()->json(['status' => $booking?->status])->header('Cache-Control', 'no-store');
    }
    $kunjungan = $booking ? Kunjungan::where('booking_id', $booking->id)->first() : null;
    $posisi = $kunjungan ? Layanan::posisi($kunjungan) : [];

    return response()->view('kunjungan.status', compact('booking', 'posisi'))->header('Cache-Control', 'no-store');
})->middleware('throttle:status-booking')->name('booking.status');
Route::post('/booking/batal', function (Request $r) {
    $data = $r->validate(['kode' => 'required|string|max:60', 'no_wa' => 'required|string|max:20']);
    $kode = Janji::batalkan(strtoupper(trim($data['kode'])), $data['no_wa']);

    return redirect()->route('booking.status', compact('kode'))->with('pesan', 'Jadwal kedatangan dibatalkan. Jadwalnya dibuka kembali.');
})->middleware('throttle:5,1,batal-booking')->name('booking.batal');

Route::middleware('throttle:display-publik')->group(function () {
    Route::get('/display', [PanelKunjungan::class, 'display']);
    Route::get('/display/status', [PanelKunjungan::class, 'status']);
});

Route::prefix('panel')->middleware('auth')->group(function () {
    Route::get('/survei-qr', [Survei::class, 'poster'])->name('survei.poster');
    Route::middleware('role:petugas_loket|admin_layanan|super_admin')->group(function () {
        Route::get('/loket', [PanelKunjungan::class, 'loket'])->name('loket');
        Route::post('/loket', [PanelKunjungan::class, 'panggil']);
    });
    Route::get('/booking', [PanelKunjungan::class, 'booking'])->middleware('role:admin_layanan|super_admin|pegawai')->name('booking.panel');
    Route::post('/booking/{id}', function (Request $r, int $id) {
        $data = $r->validate([
            'status' => 'required|in:disetujui,dijadwalkan_ulang,ditolak',
            'status_awal' => 'sometimes|required|in:menunggu,disetujui,dijadwalkan_ulang',
            'jadwal_awal' => 'sometimes|required|date_format:Y-m-d\TH:i',
            'alasan' => 'nullable|required_if:status,ditolak,dijadwalkan_ulang|string|max:255',
            'jadwal_final' => 'exclude_unless:status,dijadwalkan_ulang|required|date_format:Y-m-d\TH:i',
        ], [
            'alasan.required_if' => 'Tuliskan alasan penolakan atau perubahan jadwal.',
            'jadwal_final.required' => 'Pilih tanggal dan jam baru untuk menjadwalkan ulang.',
        ]);
        Janji::putuskan($id, $data);

        return back()->with('pesan', 'Status booking diperbarui.')->with('booking_id', $id)
            ->with('booking_url', route('booking.panel', ['pilih' => $id]).'#janji-'.$id);
    })->middleware('role:admin_layanan|super_admin')->name('booking.keputusan');
    Route::get('/kunjungan', [PanelKunjungan::class, 'kunjungan'])->middleware('role:admin_layanan|super_admin|resepsionis|ketua_tim')->name('kunjungan.panel');
    Route::middleware('role:super_admin|resepsionis')->group(function () {
        Route::get('/informasi', PusatInformasi::class)->name('informasi');
        Route::get('/informasi/pegawai', [PusatInformasi::class, 'pegawai'])->name('informasi.pegawai');
        Route::post('/informasi/datang/{id}', [PusatInformasi::class, 'datang'])->whereNumber('id')->name('informasi.datang');
        Route::post('/kunjungan/{id}/keluar', function (int $id) {
            $kode = Layanan::keluar($id);

            return back()->with('pesan', 'Waktu keluar '.$kode.' tercatat.');
        })->whereNumber('id')->name('kunjungan.keluar');
        Route::get('/kunjungan/vip', fn () => view('kunjungan.daftar', [
            'kategori' => 'tamu', 'vip' => true,
        ]));
        Route::post('/kunjungan/vip', function (FormKunjungan $r) {
            $data = $r->validated();
            $data['foto_path'] = unggah($r->file('foto'), 'kunjungan');
            $k = Layanan::kunjungi($data, true);

            return redirect('/panel/kunjungan')->with('pesan', 'Tamu VIP tercatat. Kode '.$k->kode);
        });
    });
    Route::get('/laporan', Rekap::class)->middleware('role:admin_layanan|super_admin|pimpinan|ketua_tim')->name('laporan');
    Route::get('/eksekutif', DashboardEksekutif::class)->middleware('role:ketua_tim|pimpinan|super_admin')->name('eksekutif');
});
