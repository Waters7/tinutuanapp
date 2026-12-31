<?php

namespace App\Domain\Master;

use App\Domain\Integrasi\BrudelClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SinkronPegawai
{
    public function __construct(private BrudelClient $brudel) {}

    /**
     * Menyamakan pegawai dengan BRUDEL menurut NIP dan mengembalikan banyaknya yang berubah. Nomor WhatsApp dan tanda
     * security milik TINUTUAN tidak disentuh, begitu juga pegawai yang tidak ada di BRUDEL.
     */
    public function jalankan(): int
    {
        if (! $this->brudel->tersedia()) {
            throw ValidationException::withMessages(['brudel' => 'BRUDEL belum terhubung. Tempel tokennya di Pengaturan bagian Integrasi.']);
        }
        $daftar = [];
        foreach ($this->brudel->pegawai() as $i => $isi) {
            $periksa = Validator::make(is_array($isi) ? $isi : [], [
                'nip' => 'required|string|max:30', 'nama' => 'required|string|max:255', 'aktif' => 'required|boolean',
                'jabatan' => 'nullable|string|max:255', 'unit' => 'nullable|string|max:255',
            ]);
            if ($periksa->fails() || isset($daftar[$isi['nip']])) {
                throw ValidationException::withMessages(['brudel' => 'Pegawai BRUDEL pada baris '.($i + 1).' tidak lengkap atau ganda. Tidak ada data yang diubah.']);
            }
            $daftar[$isi['nip']] = $periksa->validated();
        }

        return DB::transaction(function () use ($daftar): int {
            $unit = DB::table('unit_kerja')->pluck('id', 'nama')->mapWithKeys(fn (int $id, string $nama): array => [self::sebutan($nama) => $id]);
            $tercatat = Pegawai::whereIn('nip', array_map(strval(...), array_keys($daftar)))->lockForUpdate()->get()->keyBy('nip');
            $berubah = 0;
            foreach ($daftar as $nip => $isi) {
                $pegawai = $tercatat->get($nip) ?? new Pegawai(['nip' => (string) $nip]);
                $pegawai->fill(['nama' => $isi['nama'], 'aktif' => (bool) $isi['aktif']] + array_filter([
                    'jabatan' => $isi['jabatan'] ?? null, 'unit_kerja_id' => $unit[self::sebutan($isi['unit'] ?? '')] ?? null,
                ]));
                // Tanpa pemeriksaan ini nilai aktif 1 dan true dianggap berbeda sehingga semua baris tampak berubah.
                if (! $pegawai->exists || $pegawai->isDirty(['nama', 'jabatan', 'unit_kerja_id']) || (bool) $pegawai->getOriginal('aktif') !== (bool) $isi['aktif']) {
                    $pegawai->save();
                    $berubah++;
                }
            }
            if ($berubah) {
                audit('master.sinkron-pegawai', ['jumlah' => $berubah]);
            }

            return $berubah;
        });
    }

    /** BRUDEL menulis jurusan tanpa kata "Jurusan", dan Jurusan Gizi di sana bernama Gizi dan Dietetika. */
    private static function sebutan(string $unit): string
    {
        $nama = Str::chopStart(mb_strtolower(trim($unit)), 'jurusan ');

        return $nama === 'gizi dan dietetika' ? 'gizi' : $nama;
    }
}
