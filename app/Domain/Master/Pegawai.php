<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Pegawai extends Model
{
    /** Awalan jabatan pimpinan, dari yang paling atas. */
    private const PIMPINAN = ['direktur', 'wakil direktur', 'ketua', 'sekretaris', 'kepala', 'koordinator'];

    /** Yang biasa diketik orang. Di BRUDEL jabatannya ditulis lengkap dan urutannya memakai angka Romawi. */
    private const SINGKATAN = [
        'wadir' => 'wakil direktur', 'kajur' => 'ketua jurusan', 'sekjur' => 'sekretaris jurusan', 'kaprodi' => 'kepala prodi',
        'kasubbag' => 'kepala subbagian', 'kasubag' => 'kepala subbagian', 'tlm' => 'teknologi laboratorium medis',
        'kesling' => 'kesehatan lingkungan', 'promkes' => 'promosi kesehatan', '1' => 'i', '2' => 'ii', '3' => 'iii',
    ];

    protected $table = 'pegawai';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    /** Setiap kata harus ada pada nama, jabatan atau unitnya, jadi "kajur gizi" menemukan Ketua Jurusan Gizi. */
    public function scopeCari(Builder $query, string $kata): void
    {
        $kata = (string) preg_replace(['/\bd[\s-]?(iii|3)\b/', '/\bd[\s-]?(iv|4)\b/', '/\bwadir(?=\d)/'], ['diii', 'sarjana terapan', 'wadir '], mb_strtolower($kata));
        $daftar = collect(preg_split('/[^\p{L}\p{N}]+/u', $kata, flags: PREG_SPLIT_NO_EMPTY) ?: [])
            ->flatMap(fn (string $satu): array => explode(' ', self::SINGKATAN[$satu] ?? $satu));
        if ($daftar->isEmpty()) {
            $query->whereRaw('1 = 0');
        }
        foreach ($daftar->take(12) as $satu) {
            // Angka Romawi harus utuh, supaya Wakil Direktur I tidak ikut menemukan II dan III.
            $query->where(fn (Builder $q): Builder => in_array($satu, ['i', 'ii', 'iii'], true)
                ? $q->whereLike('nama', "$satu %")->orWhereLike('jabatan', "% $satu")
                : $q->whereLike('nama', "%$satu%")->orWhereLike('jabatan', "%$satu%")
                    ->orWhereHas('unitKerja', fn (Builder $unit): Builder => $unit->whereLike('nama', "%$satu%")));
        }
    }

    /**
     * Pimpinan lebih dulu menurut jabatannya, lalu yang lain menurut nama.
     *
     * @param  Collection<int, self>  $daftar
     * @return Collection<int, self>
     */
    public static function urutkan(Collection $daftar): Collection
    {
        return $daftar->sortBy(fn (self $p): array => [$p->tingkat(), $p->pimpinan() ? $p->jabatan : '', $p->nama])->values();
    }

    /** Angka kecil berarti jabatannya lebih tinggi. */
    public function tingkat(): int
    {
        $jabatan = mb_strtolower((string) $this->jabatan);
        foreach (self::PIMPINAN as $tingkat => $awalan) {
            if (str_starts_with($jabatan, $awalan)) {
                return $tingkat;
            }
        }

        return count(self::PIMPINAN);
    }

    public function pimpinan(): bool
    {
        return $this->tingkat() < count(self::PIMPINAN);
    }

    /** Jabatan tanpa kode golongan seperti (JFT) yang tidak berarti bagi tamu. */
    public function jabatanRingkas(): string
    {
        return trim((string) preg_replace('/\s*\((JFT|JFU|SMU)\)/', '', (string) $this->jabatan));
    }

    /** Jabatan dan unitnya. Unit tidak diulang bila sudah jelas dari jabatannya. */
    public function keterangan(): string
    {
        $jabatan = $this->jabatanRingkas();
        $unit = (string) $this->unitKerja?->nama;

        return collect([$jabatan, $this->tingkat() < 2 || Str::contains($jabatan, $unit, ignoreCase: true) ? '' : $unit])->filter()->implode(', ');
    }
}
