<?php

namespace App\Domain\Integrasi;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/** Token yang ditempel di halaman Integrasi. Disimpan terenkripsi, didahulukan daripada berkas .env dan tidak pernah ditampilkan lagi. */
final class TokenSambungan
{
    /** Kosong bila belum ditempel, atau tidak dapat dibuka lagi karena APP_KEY sudah diganti. */
    public function ambil(string $kode): ?string
    {
        $isi = DB::table('token_sambungan')->where('kode', $kode)->value('token');

        try {
            return $isi === null ? null : Crypt::decryptString($isi);
        } catch (DecryptException) {
            return null;
        }
    }

    public function simpan(string $kode, #[SensitiveParameter] string $token): void
    {
        DB::table('token_sambungan')->upsert([[
            'kode' => $kode, 'token' => Crypt::encryptString($token), 'disimpan_oleh' => auth()->id(), 'disimpan_pada' => now('UTC'),
        ]], ['kode']);
        audit('Token integrasi disimpan', ['aplikasi' => $kode]);
    }

    public function hapus(string $kode): void
    {
        if (DB::table('token_sambungan')->where('kode', $kode)->delete()) {
            audit('Token integrasi dihapus', ['aplikasi' => $kode]);
        }
    }

    /** @return Collection<string, object{kode: string, disimpan_pada: string, oleh: ?string}> */
    public function tercatat(): Collection
    {
        return DB::table('token_sambungan as t')->leftJoin('users as u', 'u.id', '=', 't.disimpan_oleh')
            ->get(['t.kode', 't.disimpan_pada', 'u.name as oleh'])->keyBy('kode');
    }
}
