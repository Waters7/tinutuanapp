<?php

namespace App\Domain\Master;

use Illuminate\Support\Facades\DB;

final class Penomoran
{
    public const FORMAT = [
        'kunjungan' => ['KJ', '{prefix}-{tanggal}-{no}'],
        'booking' => ['BK', '{prefix}-{tanggal}-{no}'],
        'antrian' => ['L', '{prefix}-{no}'],
        'peminjaman' => ['PJ', '{prefix}-{tanggal}-{no}'],
        'tagihan' => ['TG', '{prefix}-{tanggal}-{no}'],
        'legalisir' => ['LGL', '{no}/{prefix}/PKK/{bulan_romawi}/{tahun}'],
        'berita_acara' => ['BA-KEAM', '{no}/{prefix}/{bulan_romawi}/{tahun}'],
        'surat_masuk' => ['AG', '{prefix}/{no}/{tahun}'],
        'surat_keluar' => ['UM', '{prefix}/{no}/{bulan_romawi}/{tahun}'],
        'paket' => ['PK', '{prefix}-{bulanhari}-{no}'],
        'tiket' => ['TK', '{prefix}-{no}'],
        'cctv' => ['CC', '{prefix}-{tanggal}-{no}'],
    ];

    public function buat(string $jenis, ?string $awalan = null): string
    {
        $hari = now('Asia/Makassar');
        $setelan = DB::table('format_nomor')->where('jenis', $jenis)->first();
        [$prefix,$format] = self::FORMAT[$jenis] ?? throw new \InvalidArgumentException('Jenis nomor tidak dikenal');
        $prefix = $awalan ?? $setelan?->prefix ?? $prefix;
        $format = $setelan?->format ?? $format;
        $periode = match ($jenis) {
            'kunjungan','booking','antrian','peminjaman','tagihan','paket','cctv' => $hari->format('Y-m-d'),
            'tiket' => 'semua',
            default => $hari->format('Y'),
        };
        $kunci = ['jenis' => $jenis.($awalan ? '/'.$awalan : ''), 'periode' => $periode];
        $no = DB::transaction(function () use ($kunci, $prefix, $format) {
            DB::table('penomoran')->insertOrIgnore($kunci + compact('prefix', 'format') + ['created_at' => now(), 'updated_at' => now()]);
            $baris = DB::table('penomoran')->where($kunci)->lockForUpdate()->firstOrFail();
            $berikut = $baris->nomor_terakhir + 1;
            DB::table('penomoran')->where('id', $baris->id)->update(compact('prefix', 'format') + ['nomor_terakhir' => $berikut, 'updated_at' => now()]);

            return $berikut;
        }, 5);

        return strtr($format, [
            '{no}' => str_pad($no, $jenis === 'tiket' ? 4 : 3, '0', STR_PAD_LEFT),
            '{tanggal}' => $hari->format('ymd'), '{bulanhari}' => $hari->format('md'),
            '{tahun}' => $hari->format('Y'), '{prefix}' => $prefix,
            '{bulan_romawi}' => explode(' ', 'I II III IV V VI VII VIII IX X XI XII')[$hari->month - 1],
        ]);
    }
}
