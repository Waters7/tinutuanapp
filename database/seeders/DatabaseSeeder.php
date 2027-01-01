<?php

namespace Database\Seeders;

use App\Domain\Aset\ContohAset;
use App\Domain\Master\Penomoran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $stamp = ['created_at' => now(), 'updated_at' => now()];
        foreach (['UM' => 'Bagian Umum', 'GZ' => 'Jurusan Gizi', 'KP' => 'Jurusan Keperawatan', 'KB' => 'Jurusan Kebidanan'] as $kode => $nama) {
            DB::table('unit_kerja')->insertOrIgnore(compact('kode', 'nama') + ['jenis' => $kode === 'UM' ? 'bagian' : 'jurusan'] + $stamp);
            if ($kode !== 'UM') {
                DB::table('prodi')->insertOrIgnore(['kode' => 'D3'.$kode, 'nama' => str_replace('Jurusan', 'D-III', $nama), 'jurusan_kode' => $kode] + $stamp);
            }
        }
        foreach (['L' => 'Legalisir', 'I' => 'Ijazah', 'U' => 'Umum'] as $kode => $nama) {
            DB::table('jenis_layanan')->insertOrIgnore(compact('kode', 'nama') + ['awalan_antrian' => $kode] + $stamp);
            $id = DB::table('jenis_layanan')->where('kode', $kode)->value('id');
            if (! DB::table('loket')->where('jenis_layanan_id', $id)->exists()) {
                $loket = DB::table('loket')->insertGetId(['nama' => 'Loket '.$id, 'jenis_layanan_id' => $id] + $stamp);
                DB::table('jenis_layanan')->where('id', $id)->update(['loket_id' => $loket]);
            }
        }
        foreach (Penomoran::FORMAT as $jenis => [$prefix,$format]) {
            DB::table('format_nomor')->insertOrIgnore(compact('jenis', 'prefix', 'format') + $stamp);
        }

        if (app()->environment('local', 'testing')) {
            $this->contoh($stamp);
        }
        $this->call(KampusSeeder::class);
    }

    /** @param array<string, mixed> $stamp */
    private function contoh(array $stamp): void
    {
        $test = app()->environment('testing');
        $sandi = $test ? 'password' : config('tinutuan.sandi');
        if (! $sandi || (! $test && ! preg_match('/^[0-9]{4,6}$/D', (string) config('tinutuan.pin')))) {
            $this->command?->warn('Atur TINUTUAN_SANDI_LOKAL dan TINUTUAN_PIN_LOKAL untuk mengisi akun contoh.');

            return;
        }
        $hash = Hash::make($sandi);
        // Akun uji langsung lengkap. Akun lokal melengkapinya sendiri saat pertama masuk.
        $lengkap = $test ? ['pertanyaan_keamanan' => 'hewan', 'jawaban_keamanan' => Hash::make('milo'), 'sandi_diganti_pada' => now(), 'foto_path' => 'pengguna/contoh.jpg'] : [];
        $nama = ['Adrian Roring', 'Lidya Mandagi', 'Rani Lumentut', 'Johan Kaunang', 'Dewi Tumbelaka', 'Grace Mamahit', 'Ferry Wenas', 'Maya Warouw', 'Andre Pangemanan', 'Rina Sumual', 'Yanto Kairupan', 'Nita Langi', 'Stevi Rumondor', 'Deni Lasut', 'Meity Tangkudung'];
        // Urutannya mengikuti nama di atas. Pegawai tanpa peran tidak mempunyai akun.
        $roles = ['super_admin', 'admin_layanan', 'resepsionis', 'admin_layanan', null, 'keuangan', 'kepala_keamanan', 'pegawai', 'pimpinan', null, 'admin_layanan', 'admin_layanan', null, 'security', 'ketua_tim'];
        foreach ($roles as $i => $role) {
            $nip = 'DEMO'.str_pad($i + 1, 4, '0', STR_PAD_LEFT);
            $loket = match ($i) {
                3 => 1,10 => 2,11 => 3,default => null
            };
            $jabatan = match ($i) {
                0 => 'Wakil Direktur I',7 => 'Ketua Jurusan Gizi',9 => 'Kepala Subbag Umum',14 => User::PERAN['ketua_tim'][0],default => $role ? User::PERAN[$role][0] : 'Staf umum'
            };
            DB::table('pegawai')->insertOrIgnore(['nip' => $nip, 'nama' => $nama[$i], 'jabatan' => $jabatan, 'unit_kerja_id' => $i === 7 ? 2 : 1, 'is_security' => in_array($i, [6, 13], true)] + $stamp);
            if (! $role) {
                continue;
            }
            $email = ($i === 0 ? 'admin' : $role.$loket).'@tinutuan.test';
            $user = User::firstOrCreate(compact('email'), ['name' => $nama[$i], 'password' => $hash, 'pegawai_id' => DB::table('pegawai')->where('nip', $nip)->value('id'), 'loket_id' => $loket, 'aktif' => true] + $lengkap);
            if ($user->wasRecentlyCreated) {
                $user->assignRole($role);
            }
        }
        if (! DB::table('pos_jaga')->exists()) {
            DB::table('pos_jaga')->insert(['nama' => 'Pos Utama', 'pin_hash' => Hash::make($test ? '1234' : config('tinutuan.pin'))] + $stamp);
        }
        foreach ([['2024001', 'Anita Wuisan', 'aktif'], ['2020001', 'Sinta Mamahit', 'lulus']] as [$nim,$nama,$status]) {
            DB::table('mahasiswa_alumni')->insertOrIgnore(compact('nim', 'nama', 'status') + ['angkatan' => substr($nim, 0, 4), 'prodi_kode' => 'D3GZ', 'tahun_lulus' => $status === 'lulus' ? 2023 : null, 'nomor_ijazah' => $status === 'lulus' ? 'DEMO/2023/001' : null, 'tahap_ijazah' => $status === 'lulus' ? 'terbit' : null, 'sumber_nomor_ijazah' => 'manual'] + $stamp);
        }
        ContohAset::run();
    }
}
