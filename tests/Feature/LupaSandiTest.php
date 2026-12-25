<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed();
    $this->user = User::role('pegawai')->firstOrFail();
});

it('masuk dengan nama pengguna maupun email', function (string $akun): void {
    $this->user->update(['username' => 'budi']);

    $this->post('/login', ['email' => $akun, 'password' => 'password'])->assertRedirect('/panel');

    $this->assertAuthenticatedAs($this->user);
})->with(['budi', ' Budi ', 'pegawai@tinutuan.test']);

it('memulihkan kata sandi dengan jawaban keamanan dan mengeluarkan sesi lain', function (): void {
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert(['id' => 'sesi-lama', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time()]);

    $this->post('/lupa-sandi', ['akun' => $this->user->email])->assertRedirect('/lupa-sandi');
    $this->get('/lupa-sandi')->assertOk()->assertSee(User::PERTANYAAN['hewan']);
    $this->post('/lupa-sandi/ganti', ['jawaban' => ' MILO ', 'sandi_baru' => 'sandi-pulih-26', 'sandi_baru_confirmation' => 'sandi-pulih-26'])->assertRedirect('/login');

    expect(Hash::check('sandi-pulih-26', $this->user->fresh()->password))->toBeTrue()
        ->and($this->user->fresh()->belumLengkap())->toBe([]);
    $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);
    $this->assertDatabaseHas('activity_log', ['description' => 'Pulihkan kata sandi', 'causer_id' => $this->user->id]);
});

it('menutup pemulihan setelah lima jawaban salah walau akun ditulis berbeda', function (): void {
    $this->user->update(['username' => 'budi']);
    $isi = ['sandi_baru' => 'sandi-pulih-26', 'sandi_baru_confirmation' => 'sandi-pulih-26'];
    foreach (range(1, 5) as $ke) {
        $this->travel(2)->minutes();
        $this->post('/lupa-sandi', ['akun' => $ke % 2 ? 'budi' : $this->user->email]);
        $this->post('/lupa-sandi/ganti', ['jawaban' => 'salah '.$ke] + $isi)->assertSessionHasErrors('jawaban');
    }
    $this->travel(2)->minutes();

    $this->post('/lupa-sandi/ganti', ['jawaban' => 'milo'] + $isi)->assertSessionHasErrors('jawaban');

    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();
});

it('tidak membedakan akun yang tidak ada dan menolak akun nonaktif', function (): void {
    $this->post('/lupa-sandi', ['akun' => 'tidak-ada']);
    $pertama = $this->get('/lupa-sandi')->assertOk()->assertSee('Kata sandi baru')->getContent();
    expect(collect(User::PERTANYAAN)->contains(fn (string $tanya): bool => str_contains($pertama, e($tanya))))->toBeTrue();

    $this->user->update(['aktif' => false]);
    $this->post('/lupa-sandi', ['akun' => $this->user->email]);
    $this->post('/lupa-sandi/ganti', ['jawaban' => 'milo', 'sandi_baru' => 'sandi-pulih-26', 'sandi_baru_confirmation' => 'sandi-pulih-26'])->assertSessionHasErrors('jawaban');
});
