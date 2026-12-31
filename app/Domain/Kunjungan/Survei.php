<?php

namespace App\Domain\Kunjungan;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Penilaian pengunjung setelah dilayani, satu kali untuk setiap kunjungan. */
class Survei
{
    /** Aspek yang dinilai 1 hingga 5. Kolom nilai menyimpan kepuasan. */
    public const ASPEK = [
        'keramahan' => 'Keramahan',
        'kebersihan' => 'Kebersihan',
        'informasi' => 'Informasi jelas',
        'nilai' => 'Kepuasan',
    ];

    public function form(): View
    {
        return view('kunjungan.survei');
    }

    /** Kode QR untuk dicetak dan ditempel di loket. */
    public function poster(): View
    {
        return view('kunjungan.survei-poster');
    }

    public function kirim(Request $request): RedirectResponse
    {
        $data = $request->validate(array_fill_keys(array_keys(self::ASPEK), 'required|integer|between:1,5') + [
            'kode' => 'required_without:nomor|nullable|string|max:60',
            'nomor' => 'required_without:kode|nullable|string|max:20',
            'komentar' => 'nullable|string|max:255',
        ], ['required' => 'Beri nilai 1 sampai 5 untuk :attribute.', 'nomor.required_without' => 'Tulis nomor antrian Anda.'], self::ASPEK);
        $kunjungan = isset($data['kode'])
            ? Kunjungan::where('kode', strtoupper($data['kode']))->firstOrFail()
            : $this->cari($data['nomor']);
        $kolom = isset($data['kode']) ? 'kode' : 'nomor';
        if (! $kunjungan->waktu_keluar && DB::table('antrian')->where('kunjungan_id', $kunjungan->id)->whereNull('deleted_at')->where('status', '!=', 'selesai')->exists()) {
            throw ValidationException::withMessages([$kolom => 'Layanan untuk nomor ini belum selesai. Isi survei setelah Anda dilayani.']);
        }
        $masuk = DB::table('survei_kepuasan')->insertOrIgnore([
            ...array_intersect_key($data, self::ASPEK),
            'kunjungan_id' => $kunjungan->id, 'komentar' => $data['komentar'] ?? null,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);
        if ($kolom === 'kode') {
            return back()->with('pesan', $masuk ? 'Terima kasih atas penilaian Anda.' : 'Kunjungan ini sudah dinilai.');
        }
        if (! $masuk) {
            throw ValidationException::withMessages(['nomor' => 'Nomor antrian ini sudah dinilai.']);
        }

        return to_route('survei')->with('survei_terkirim', true);
    }

    /**
     * Nomor antrian berulang setiap hari, sehingga hanya kunjungan hari ini yang diterima. Tamu yang menemui orang tidak
     * memiliki nomor dan menulis kode kunjungannya.
     */
    private function cari(string $nomor): Kunjungan
    {
        $nomor = strtoupper(trim($nomor));
        $cocok = preg_match('/^([A-Z]+)[^A-Z0-9]*([0-9]{1,6})$/D', $nomor, $bagian);
        $id = $cocok ? Layanan::hariIni()->where('kode_tampil', $bagian[1].'-'.str_pad($bagian[2], 3, '0', STR_PAD_LEFT))->value('kunjungan_id') : null;
        $kunjungan = $id ? Kunjungan::find($id)
            : Kunjungan::where('kode', $nomor)->where('waktu_masuk', '>=', now('Asia/Makassar')->startOfDay()->utc())->first();
        if (! $kunjungan) {
            throw ValidationException::withMessages(['nomor' => 'Nomor antrian tidak ditemukan untuk hari ini. Tulis seperti pada tiket, misalnya L-001.']);
        }

        return $kunjungan;
    }
}
