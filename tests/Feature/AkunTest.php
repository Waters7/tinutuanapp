<?php

use App\Filament\Pages\KelolaUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed();
});

it('mengganti kata sandi sendiri dan mengeluarkan sesi di perangkat lain', function (): void {
    config(['session.driver' => 'database']);
    $user = User::role('pegawai')->firstOrFail();
    $lain = User::role('pimpinan')->firstOrFail();
    foreach (['sesi-ponsel' => $user->id, 'sesi-orang-lain' => $lain->id] as $id => $userId) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
    }
    $this->get('/panel/akun')->assertRedirect('/login');
    $this->actingAs($user)->get('/panel/akun')->assertOk()->assertSee($user->email);

    $this->post('/panel/akun/sandi', [
        'sandi_lama' => 'password', 'sandi_baru' => 'rahasia-baru-26', 'sandi_baru_confirmation' => 'rahasia-baru-26',
    ])->assertRedirect('/panel/akun')->assertSessionHasNoErrors();

    expect(Hash::check('rahasia-baru-26', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('sessions', ['id' => 'sesi-ponsel']);
    $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
    $this->assertDatabaseHas('activity_log', ['description' => 'Ganti kata sandi', 'causer_id' => $user->id]);
    $this->get('/panel')->assertOk();
});

it('menolak kata sandi baru yang tidak memenuhi syarat', function (array $ubah, string $kolom): void {
    $user = User::role('pegawai')->firstOrFail();
    $data = ['sandi_lama' => 'password', 'sandi_baru' => 'rahasia-baru-26', 'sandi_baru_confirmation' => 'rahasia-baru-26'];

    $this->actingAs($user)->post('/panel/akun/sandi', $ubah + $data)->assertSessionHasErrors($kolom)
        ->assertSessionMissing('_old_input.sandi_lama')->assertSessionMissing('_old_input.sandi_baru');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
})->with([
    'sandi lama salah' => [['sandi_lama' => 'keliru'], 'sandi_lama'],
    'terlalu pendek' => [['sandi_baru' => 'pendek', 'sandi_baru_confirmation' => 'pendek'], 'sandi_baru'],
    'pengulangan berbeda' => [['sandi_baru_confirmation' => 'rahasia-lain-26'], 'sandi_baru'],
]);

it('menyiapkan super admin baru dari server', function (): void {
    $this->artisan('tinutuan:admin', ['email' => 'Kepala@Kampus.test', '--nama' => 'Kepala Layanan'])
        ->expectsQuestion('Kata sandi, minimal 10 karakter', 'sandi-server-26')
        ->expectsQuestion('Ulangi kata sandi', 'sandi-server-26')
        ->assertSuccessful();

    $admin = User::where('email', 'kepala@kampus.test')->firstOrFail();
    expect($admin->hasRole('super_admin'))->toBeTrue()->and($admin->aktif)->toBeTrue();
    $this->post('/login', ['email' => 'kepala@kampus.test', 'password' => 'sandi-server-26'])->assertRedirect('/panel');
});

it('tidak menyentuh akun yang sudah ada tanpa persetujuan atau dengan sandi yang tidak sama', function (): void {
    $user = User::role('pegawai')->firstOrFail();
    $tanya = "Akun {$user->email} sudah ada. Jadikan super admin aktif dan ganti kata sandinya?";

    $this->artisan('tinutuan:admin', ['email' => $user->email])->expectsConfirmation($tanya, 'no')->assertFailed();
    $this->artisan('tinutuan:admin', ['email' => $user->email])->expectsConfirmation($tanya, 'yes')
        ->expectsQuestion('Kata sandi, minimal 10 karakter', 'sandi-server-26')
        ->expectsQuestion('Ulangi kata sandi', 'sandi-server-27')->assertFailed();

    expect($user->fresh()->hasRole('super_admin'))->toBeFalse()
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('membuat pengguna baru yang dapat masuk dan mewajibkan loket untuk petugas loket', function (): void {
    $this->actingAs(User::role('super_admin')->firstOrFail());
    $peran = Role::findByName('petugas_loket')->id;
    $data = ['name' => 'Petugas Baru', 'email' => 'baru@tinutuan.test', 'password' => 'sandi-baru-26', 'roles' => [$peran], 'aktif' => true];

    $this->get('/panel')->assertOk()->assertSee('/panel/master/pengguna', false);
    $halaman = Livewire::test(KelolaUser::class)->assertActionHasLabel('create', 'Tambah pengguna');
    $halaman->callAction('create', $data)->assertHasActionErrors(['loket_id' => 'required']);
    $this->assertDatabaseMissing('users', ['email' => 'baru@tinutuan.test']);
    Livewire::test(KelolaUser::class)->callAction('create', $data + ['loket_id' => 2])->assertHasNoActionErrors();

    $baru = User::where('email', 'baru@tinutuan.test')->sole();
    expect($baru->hasRole('petugas_loket'))->toBeTrue()->and($baru->loket_id)->toBe(2)
        ->and(auth()->validate(['email' => 'baru@tinutuan.test', 'password' => 'sandi-baru-26']))->toBeTrue();
});

it('mengantar petugas dari halaman depan ke formulir catatan setelah masuk', function (): void {
    $tautan = ['/panel/surat', '/panel/kunjungan/vip'];
    $halaman = $this->get('/')->assertOk()->assertSee('href="/terima-paket"', false);
    foreach ($tautan as $url) {
        $halaman->assertSee('href="'.$url, false);
        $this->get($url)->assertRedirect('/login');
        $this->post('/login', ['email' => 'resepsionis@tinutuan.test', 'password' => 'password'])->assertRedirect($url);
        $this->get($url)->assertOk();
        $this->post('/keluar');
    }

    $this->actingAs(User::role('keuangan')->firstOrFail())->get('/')->assertOk()
        ->assertDontSee('/panel/terima-paket')->assertDontSee('/panel/kunjungan/vip')->assertSee('Lapor kejadian');
});

it('mencegah super admin mengunci akunnya sendiri', function (): void {
    $admin = User::role('super_admin')->firstOrFail();
    $this->actingAs($admin);

    Livewire::test(KelolaUser::class)->callTableAction('edit', $admin, ['aktif' => false])->assertHasTableActionErrors(['aktif']);
    Livewire::test(KelolaUser::class)->callTableAction('edit', $admin, ['roles' => [Role::findByName('pegawai')->id]])->assertHasTableActionErrors(['roles']);

    expect($admin->fresh()->aktif)->toBeTrue()->and($admin->fresh()->hasRole('super_admin'))->toBeTrue();
});

it('mencatat perubahan data master tanpa menyimpan isinya', function (): void {
    $this->actingAs(User::role('super_admin')->firstOrFail());
    $user = User::role('pegawai')->firstOrFail();

    Livewire::test(KelolaUser::class)
        ->callTableAction('edit', $user, ['name' => 'Nama Rahasia', 'password' => 'sandi-dari-admin'])
        ->assertHasNoTableActionErrors();

    $log = DB::table('activity_log')->where('description', 'master.users.ubah')->sole();
    expect(json_decode($log->properties, true))->toBe(['id' => $user->id, 'kolom' => ['name', 'password', 'sandi_diganti_pada']])
        ->and($log->properties)->not->toContain('Nama Rahasia');
});

it('menyediakan masuk cepat hanya di lingkungan lokal pada komputer yang sama', function (string $lingkungan, string $ip, string $host, bool $boleh): void {
    $this->seed();
    $this->app->detectEnvironment(fn (): string => $lingkungan);
    $this->withServerVariables(['REMOTE_ADDR' => $ip])->withSession(['_token' => 'uji']);

    $halaman = $this->get("http://$host/login")->assertOk();
    $respons = $this->post("http://$host/login/lokal", ['_token' => 'uji']);

    if ($boleh) {
        $halaman->assertSee('Masuk sebagai super admin');
        $respons->assertRedirect('/panel');
        expect(auth()->user()->hasRole('super_admin'))->toBeTrue();
    } else {
        $halaman->assertDontSee('Masuk sebagai super admin');
        $respons->assertNotFound();
        $this->assertGuest();
    }
})->with([
    'komputer pengembang' => ['local', '127.0.0.1', '127.0.0.1', true],
    'server kampus' => ['production', '127.0.0.1', '127.0.0.1', false],
    'perangkat lain di jaringan' => ['local', '192.168.1.20', '127.0.0.1', false],
    'alamat publik' => ['local', '127.0.0.1', 'tinutuan.kampus.ac.id', false],
]);
