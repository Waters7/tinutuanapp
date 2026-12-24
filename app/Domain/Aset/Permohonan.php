<?php

namespace App\Domain\Aset;

use App\Domain\Kalender\Agenda;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Permohonan
{
    public function form(Request $r)
    {
        $sewa = $r->is('sewa');
        $aset = Aset::with('tarif')->where('aktif', true)->where($sewa ? 'bisa_disewa' : 'bisa_dipinjam', true)->get();
        $hari = CarbonImmutable::today(KelolaPinjaman::ZONA);
        $unit = $sewa ? null : DB::table('unit_kerja')->where('id', $r->user()->pegawai?->unit_kerja_id)->value('nama');
        $isi = Peminjaman::terisi($hari->utc(), $hari->addYear()->utc())->get(['aset_id', 'mulai', 'selesai'])
            ->map(fn ($p) => [$p->aset_id, $p->mulai->setTimezone(KelolaPinjaman::ZONA)->format('Y-m-d'), $p->mulai->setTimezone(KelolaPinjaman::ZONA)->hour, $p->selesai->setTimezone(KelolaPinjaman::ZONA)->hour]);
        $libur = Agenda::where('memblokir_layanan', true)->where('selesai', '>=', $hari->toDateString())->get(['mulai', 'selesai']);
        $milik = $sewa ? collect() : Peminjaman::where('pemohon_id', auth()->id())->latest()->take(12)->get();

        return view('aset.form', compact('sewa', 'aset', 'hari', 'isi', 'libur', 'milik', 'unit'));
    }

    public function ajukan(PermohonanRequest $r)
    {
        $sewa = $r->is('sewa');
        $p = KelolaPinjaman::ajukan($r->validated(), $sewa);

        return redirect(KelolaPinjaman::tautan($p))->with('success', 'Permohonan terkirim');
    }

    private function akses(Request $r, Peminjaman $p): void
    {
        abort_unless($p->jenis === 'sewa'
            ? hash_equals($p->akses_hash, hash('sha256', $r->string('akses')->toString()))
            : auth()->id() && $p->pemohon_id == auth()->id(), 403);
    }

    public function status(Request $r, string $kode)
    {
        $p = Peminjaman::where('kode', $kode)->firstOrFail();
        $this->akses($r, $p);
        if ($r->boolean('pdf')) {
            abort_unless($p->tagihan?->status === 'terverifikasi', 403);

            return Pdf::loadView('aset.pdf', compact('p'))->download("Perjanjian-$kode.pdf");
        }

        return view('aset.status', compact('p'));
    }

    public function jadwal(JawabanJadwalRequest $r, string $kode): RedirectResponse
    {
        $p = Peminjaman::where('kode', $kode)->firstOrFail();
        $this->akses($r, $p);
        $terima = $r->validated('jawaban') === 'terima';
        KelolaPinjaman::jawab($p, $r->validated('tawaran_id'), $terima);

        return redirect(KelolaPinjaman::tautan($p))->with('success', $terima
            ? 'Jadwal baru diterima. Permohonan menunggu verifikasi.'
            : 'Jadwal awal tetap diajukan.');
    }

    public function bukti(Request $r, string $kode)
    {
        $r->validate(['bukti' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240']);
        DB::transaction(function () use ($r, $kode) {
            $p = Peminjaman::where('kode', $kode)->lockForUpdate()->firstOrFail();
            $this->akses($r, $p);
            $t = $p->tagihan;
            if (! $t || $p->status !== Status::Disetujui || $t->jatuh_tempo->isPast() || ($t->bukti_path && $t->status !== 'ditolak')) {
                throw ValidationException::withMessages(['bukti' => 'Tagihan tidak dapat menerima bukti baru.']);
            }
            $t->update(['bukti_path' => unggah($r->file('bukti'), 'pembayaran'), 'status' => 'menunggu']);
            $p->update(['alasan' => null]);
            audit('peminjaman.bukti', ['kode' => $kode]);
        });

        return back()->with('success', 'Bukti diterima. Menunggu verifikasi keuangan.');
    }
}
