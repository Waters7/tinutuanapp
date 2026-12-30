<?php

use App\Console\CadangkanDatabase;
use App\Console\RetensiFoto;
use App\Domain\Aset\KelolaPinjaman;
use App\Domain\Kalender\SinkronAgenda;
use App\Domain\Master\SinkronProdi;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

Artisan::command('tinutuan:retensi-foto', function (RetensiFoto $retensi) {
    $this->info($retensi->jalankan().' foto melewati masa retensi.');
})->purpose('Hapus foto berusia satu tahun kecuali lampiran berita acara');

Artisan::command('tinutuan:cadangkan', function (CadangkanDatabase $cadangan) {
    $this->info($cadangan->jalankan(DB::connection()->getConfig()));
})->purpose('Cadangkan MySQL ke penyimpanan privat dan simpan 14 hari terakhir');

Artisan::command('tinutuan:admin {email : Alamat email untuk masuk} {--nama= : Nama lengkap untuk akun baru} {--username= : Nama pengguna untuk masuk, misalnya admin}', function (): int {
    $email = strtolower(trim($this->argument('email')));
    if (! Role::where(['name' => 'super_admin', 'guard_name' => 'web'])->exists()) {
        $this->error('Peran belum tersedia. Jalankan php artisan db:seed --force terlebih dahulu.');

        return 1;
    }
    $user = User::firstOrNew(compact('email'));
    if ($user->exists && ! $this->confirm("Akun $email sudah ada. Jadikan super admin aktif dan ganti kata sandinya?")) {
        $this->warn('Akun tidak diubah.');

        return 1;
    }
    $data = [
        'email' => $email,
        'nama' => $user->name ?? $this->option('nama') ?? $this->ask('Nama lengkap'),
        'password' => $this->secret('Kata sandi, minimal 10 karakter'),
        'username' => $this->option('username') ? mb_strtolower(trim($this->option('username'))) : $user->username,
        'ulang' => $this->secret('Ulangi kata sandi'),
    ];
    $periksa = Validator::make($data, [
        'email' => 'required|email|max:255', 'nama' => 'required|string|max:255',
        'password' => 'required|string|min:10|max:128', 'ulang' => 'same:password',
        'username' => ['nullable', 'regex:/^[a-z0-9._-]{3,50}$/D', Rule::unique('users')->ignore($user->id)],
    ], ['ulang.same' => 'Pengulangan kata sandi tidak sama.']);
    if ($periksa->fails()) {
        foreach ($periksa->errors()->all() as $pesan) {
            $this->error($pesan);
        }

        return 1;
    }
    DB::transaction(function () use ($user, $data): void {
        $user->fill(['name' => $data['nama'], 'password' => $data['password'], 'username' => $data['username'], 'aktif' => true])->save();
        $user->syncRoles('super_admin');
        audit('Akun super admin disiapkan', ['id' => $user->id]);
    });
    $this->info("Akun $email siap digunakan. Masuk melalui ".url('/login').'.');

    return 0;
})->purpose('Siapkan atau pulihkan akun super admin dari server');

Artisan::command('tinutuan:tagihan', function () {
    KelolaPinjaman::batalkanKedaluwarsa();
})->purpose('Batalkan sewa yang melewati batas pembayaran');

Artisan::command('tinutuan:sinkron-agenda', function (SinkronAgenda $sinkron): int {
    $gagal = false;
    foreach (SinkronAgenda::SUMBER as $sumber => $nama) {
        if (! $sinkron->tersedia($sumber)) {
            continue;
        }
        try {
            $jumlah = $sinkron->jalankan($sumber);
            $this->info("$nama · $jumlah agenda diproses.");
        } catch (ValidationException $e) {
            $gagal = true;
            $this->error($e->getMessage());
        }
    }

    return $gagal ? 1 : 0;
})->purpose('Perbarui agenda dari PANADA dan Info SPMB yang sudah terhubung');

Artisan::command('tinutuan:sinkron-prodi', function (SinkronProdi $sinkron): int {
    try {
        $this->info($sinkron->jalankan().' prodi baru ditambahkan dari PANADA.');
    } catch (ValidationException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    return 0;
})->purpose('Tambahkan prodi PANADA yang belum ada di data master');

Schedule::command('tinutuan:sinkron-agenda')->dailyAt('05:00')->timezone('Asia/Makassar')->withoutOverlapping(30);
Schedule::command('tinutuan:tagihan')->hourly()->withoutOverlapping(60);
Schedule::command('tinutuan:retensi-foto')->dailyAt('00:15')->timezone('Asia/Makassar')->withoutOverlapping();
Schedule::command('tinutuan:cadangkan')->dailyAt('01:00')->timezone('Asia/Makassar')->withoutOverlapping();
