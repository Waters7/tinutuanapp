<?php

namespace App\Console\Commands;

use App\Domain\Keamanan\AkunPetugas;
use App\Domain\Keamanan\PetugasJaga;
use App\Domain\Master\PosJaga;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Nama dan nomor telepon petugas dibaca dari berkas di luar kode supaya tidak ikut tersimpan di repositori. */
class MuatPetugasSecurity extends Command
{
    protected $signature = 'tinutuan:petugas-security {berkas=php://stdin : Berkas berisi baris "kampus;nama;nomor HP"}';

    protected $description = 'Muat daftar petugas security beserta akun masuknya';

    public function handle(): int
    {
        $isi = @file_get_contents($this->argument('berkas'));
        $baris = $isi === false ? [] : array_values(array_filter(array_map(trim(...), preg_split('/\R/u', $isi) ?: [])));
        if ($baris === []) {
            $this->error('Tidak ada baris yang dapat dibaca.');

            return self::FAILURE;
        }
        $pos = PosJaga::where('aktif', true)->pluck('id', 'nama')->mapWithKeys(fn (int $id, string $nama): array => [mb_strtolower($nama) => $id]);
        $petugas = array_map(function (string $satu) use ($pos): array {
            [$kampus, $nama, $nomor] = array_pad(array_map(trim(...), explode(';', $satu)), 3, '');

            return ['pos_jaga_id' => $pos[mb_strtolower($kampus)] ?? null, 'nama' => $nama, 'no_wa' => preg_replace('/[^0-9+]/', '', $nomor) ?: null];
        }, $baris);
        $periksa = Validator::make(['baris' => $petugas], [
            'baris.*.pos_jaga_id' => ['required', Rule::in($pos->values())],
            'baris.*.nama' => 'required|string|max:100',
            'baris.*.no_wa' => ['nullable', 'regex:/^(\+?62|0)8[0-9]{8,11}$/', 'distinct'],
        ], ['required' => ':attribute kosong atau tidak dikenal.', 'regex' => ':attribute tidak valid.', 'distinct' => ':attribute sama dengan petugas lain.'], [
            'baris.*.pos_jaga_id' => 'Kampus pada baris :position', 'baris.*.nama' => 'Nama pada baris :position', 'baris.*.no_wa' => 'Nomor HP pada baris :position',
        ]);
        if ($periksa->fails()) {
            array_map($this->error(...), $periksa->errors()->all());
            $this->error('Tidak ada data yang diubah.');

            return self::FAILURE;
        }
        [$baru, $akun] = DB::transaction(function () use ($petugas): array {
            $baru = 0;
            foreach ($petugas as $satu) {
                $baru += (int) PetugasJaga::updateOrCreate(['pos_jaga_id' => $satu['pos_jaga_id'], 'nama' => $satu['nama']], array_filter(['no_wa' => $satu['no_wa']]))->wasRecentlyCreated;
            }
            $akun = AkunPetugas::buat();
            audit('petugas_jaga.muat', compact('baru', 'akun'));

            return [$baru, $akun];
        });
        $this->info(count($petugas)." baris dibaca, $baru petugas baru, $akun akun dibuat. Cetak QR pos di Jadwal jaga, menu Petugas.");

        return self::SUCCESS;
    }
}
