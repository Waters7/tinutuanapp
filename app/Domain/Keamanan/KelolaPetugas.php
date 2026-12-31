<?php

namespace App\Domain\Keamanan;

use App\Domain\Layanan\FormLayanan;
use App\Domain\Master\PosJaga;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KelolaPetugas
{
    public function index(): View
    {
        $petugas = PetugasJaga::with('user.roles')->orderByDesc('aktif')->orderBy('id')->get();

        return view('layanan.petugas-jaga', [
            'semuaPos' => PosJaga::orderBy('id')->get(['id', 'nama', 'aktif'])
                ->filter(fn (PosJaga $pos): bool => $pos->aktif || $petugas->contains('pos_jaga_id', $pos->id)),
            'petugas' => $petugas->groupBy('pos_jaga_id'),
            'tanpaNomor' => $petugas->where('aktif', true)->whereNull('no_wa')->count(),
            'menunggu' => $petugas->filter(fn (PetugasJaga $satu): bool => $satu->aktif && (! $satu->user || ($satu->akunSecurity()?->aktif && $satu->user->sandi_diganti_pada === null)))->count(),
        ]);
    }

    public function simpan(FormLayanan $request): RedirectResponse
    {
        $data = $request->validated();
        $petugas = DB::transaction(function () use ($request, $data): PetugasJaga {
            $petugas = isset($data['id']) ? PetugasJaga::lockForUpdate()->findOrFail($data['id']) : new PetugasJaga;
            $petugas->fill([
                'nama' => $data['nama'], 'pos_jaga_id' => $data['pos_jaga_id'],
                'no_wa' => filled($data['no_wa'] ?? null) ? preg_replace('/[^0-9+]/', '', $data['no_wa']) : null,
                'aktif' => ! $petugas->exists || $request->boolean('aktif'),
            ])->save();
            $petugas->akunSecurity()?->update(['name' => $petugas->nama, 'aktif' => $petugas->aktif]);
            audit('petugas_jaga.simpan', ['id' => $petugas->id, 'aktif' => $petugas->aktif]);

            return $petugas;
        });

        return to_route('jaga.petugas')->with('success', $petugas->nama.' tersimpan.'.($petugas->aktif ? '' : ' Akunnya tidak dapat dipakai masuk lagi.'));
    }

    /** Lembar untuk ditempel di dalam pos. Satu halaman untuk tiap pos. */
    public function qr(Request $request): Response
    {
        $data = $request->validate(['pos' => 'nullable|integer']);
        $semuaPos = PosJaga::where('aktif', true)->when(isset($data['pos']), fn (Builder $query): Builder => $query->whereKey($data['pos']))->orderBy('id')->get();
        abort_if($semuaPos->isEmpty(), 404, 'Pos jaga tidak ditemukan.');

        return Pdf::loadView('layanan.qr-pos', compact('semuaPos'))->setPaper('a4')->stream('qr-masuk-security.pdf')->header('Cache-Control', 'private, no-store');
    }

    public function gantiQr(FormLayanan $request): RedirectResponse
    {
        $pos = PosJaga::findOrFail($request->integer('pos'));
        $pos->increment('versi_qr');
        audit('Ganti QR masuk pos', ['id' => $pos->id, 'pos' => $pos->nama]);

        return to_route('jaga.petugas')->with('success', 'QR '.$pos->nama.' sudah diganti. QR lama tidak berlaku dan petugas yang masuk dengan QR itu harus memindai lagi. Cetak yang baru.');
    }

    /** Slip berisi kata sandi awal. Kata sandinya tidak disimpan, sehingga slip yang hilang diganti dengan slip baru. */
    public function akun(Request $request): Response
    {
        $data = $request->validate(['petugas' => 'nullable|integer']);
        $baru = isset($data['petugas']) ? 0 : AkunPetugas::buat();
        $slip = AkunPetugas::slip($data['petugas'] ?? null);
        if ($slip === []) {
            throw ValidationException::withMessages(['petugas' => 'Tidak ada akun yang perlu dibuatkan slip. Semua petugas aktif sudah pernah masuk.']);
        }
        audit('akun_petugas.slip', ['akun_baru' => $baru, 'jumlah' => count($slip)]);

        return Pdf::loadView('layanan.slip-akun', compact('slip'))->setPaper('a4')->stream('slip-akun-security.pdf')->header('Cache-Control', 'private, no-store');
    }
}
