<?php

use App\Domain\Keamanan\AkunPetugas;
use App\Domain\Keamanan\PetugasJaga;
use App\Domain\Master\PosJaga;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed();
    $this->berkas = tempnam(sys_get_temp_dir(), 'petugas');
    $this->muat = function (string $isi): int {
        file_put_contents($this->berkas, $isi);

        return $this->artisan('tinutuan:petugas-security', ['berkas' => $this->berkas])->run();
    };
});

afterEach(fn () => @unlink($this->berkas));

it('memuat petugas beserta akun security tanpa menggandakan saat diulang', function (): void {
    $isi = "Kampus Malalayang;Budi Tular;0812 3456 7890\nkampus perkamil;Budi Tular;\n";

    expect(($this->muat)($isi))->toBe(0)->and(($this->muat)($isi))->toBe(0);

    expect(PetugasJaga::count())->toBe(2)->and(PetugasJaga::with('user')->get()->pluck('user.username')->all())->toBe(['budi.tular', 'budi.tular2']);
    $petugas = PetugasJaga::firstOrFail();
    expect($petugas->no_wa)->toBe('081234567890')->and($petugas->user->hasRole('security'))->toBeTrue()->and($petugas->user->belumLengkap())->toBe(['sandi', 'pertanyaan', 'foto']);
});

it('tidak mengubah apa pun bila ada satu baris yang salah', function (string $baris): void {
    expect(($this->muat)("Kampus Malalayang;Budi Tular;081234567890\n$baris"))->toBe(1);

    $this->assertDatabaseCount('petugas_jaga', 0);
})->with(['kampus tidak dikenal' => 'Kampus Entah;Andi;', 'nama kosong' => 'Kampus Malalayang;;', 'nomor salah' => 'Kampus Malalayang;Andi;123']);

it('mencetak slip dengan kata sandi baru hanya untuk akun yang belum pernah dipakai', function (): void {
    ($this->muat)("Kampus Malalayang;Budi Tular;\nKampus Malalayang;Andi Wowor;");
    [$budi, $andi] = PetugasJaga::with('user')->orderBy('id')->get()->pluck('user')->all();
    $andi->gantiSandiSendiri('sandi-pilihan-andi');

    $slip = AkunPetugas::slip();

    expect(array_column($slip, 'akun'))->toBe(['budi.tular'])->and(Hash::check($slip[0]['sandi'], $budi->refresh()->password))->toBeTrue()
        ->and(Hash::check('sandi-pilihan-andi', $andi->refresh()->password))->toBeTrue();
});

it('memberi slip akun hanya kepada super admin', function (): void {
    ($this->muat)('Kampus Malalayang;Budi Tular;');

    $this->actingAs(User::role('kepala_keamanan')->firstOrFail());
    $this->get(route('jaga.petugas'))->assertOk()->assertSee('Budi Tular')->assertDontSee(route('jaga.petugas.akun'));
    $this->post(route('jaga.petugas.akun'))->assertForbidden();
    $this->actingAs(User::role('security')->firstOrFail())->get(route('jaga.petugas'))->assertForbidden();
    $this->actingAs(User::role('super_admin')->firstOrFail())->post(route('jaga.petugas.akun'))->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('menutup akun petugas yang tidak bertugas lagi tanpa menyentuh akun yang perannya sudah diubah', function (): void {
    ($this->muat)("Kampus Malalayang;Budi Tular;\nKampus Malalayang;Andi Wowor;");
    [$budi, $andi] = PetugasJaga::with('user')->orderBy('id')->get()->all();
    $andi->user->syncRoles('kepala_keamanan');
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail());
    foreach ([$budi, $andi] as $satu) {
        $this->post(route('jaga.petugas.simpan'), ['id' => $satu->id, 'nama' => $satu->nama, 'pos_jaga_id' => $satu->pos_jaga_id])->assertSessionHasNoErrors();
    }

    expect($budi->user->refresh()->aktif)->toBeFalse()->and($andi->user->refresh()->aktif)->toBeTrue();
});

it('menawarkan petugas kampus itu saat jadwal masih kosong', function (): void {
    ($this->muat)("Kampus Malalayang;Budi Tular;\nKampus Parigi 7;Andi Wowor;");

    $this->actingAs(User::role('kepala_keamanan')->firstOrFail())->get(route('jaga.index', ['pos' => PosJaga::where('nama', 'Kampus Malalayang')->value('id')]))
        ->assertOk()->assertSee('value="Budi Tular"', false)->assertDontSee('value="Andi Wowor"', false);
});
