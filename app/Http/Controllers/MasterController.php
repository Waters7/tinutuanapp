<?php

namespace App\Http\Controllers;

use App\Domain\Master\FormatNomor;
use App\Domain\Master\ImporMaster;
use App\Domain\Master\PosJaga;
use App\Http\Requests\PengaturanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class MasterController extends Controller
{
    public const IMPOR = ['unit_kerja' => 'Unit kerja', 'prodi' => 'Program studi', 'pegawai' => 'Pegawai', 'mahasiswa_alumni' => 'Mahasiswa dan alumni'];

    public function index(): View
    {
        return view('pengaturan', [
            'jenisImpor' => self::IMPOR,
            'format' => FormatNomor::whereIn('jenis', ['legalisir', 'surat_masuk', 'surat_keluar', 'berita_acara'])->get(),
            'pos' => PosJaga::orderBy('nama')->get(),
            'aktivitas' => DB::table('activity_log as a')->leftJoin('users as u', 'u.id', '=', 'a.causer_id')
                ->orderByDesc('a.id')->limit(12)->get(['a.description', 'a.created_at', 'u.name']),
        ]);
    }

    public function contoh(string $jenis)
    {
        abort_unless(isset(self::IMPOR[$jenis]), 404);

        return ImporMaster::contoh($jenis);
    }

    public function simpan(PengaturanRequest $request, string $jenis): RedirectResponse
    {
        $data = $request->validated();
        if ($jenis === 'impor') {
            $jumlah = ImporMaster::impor($data['tabel'], $request->file('file'));
            audit('Impor master', ['tabel' => $data['tabel'], 'jumlah' => $jumlah]);

            return back()->with('sukses', "$jumlah baris berhasil diimpor.");
        }
        if ($jenis === 'nomor') {
            $item = FormatNomor::where('jenis', $data['jenis'])->firstOrFail();
            $lama = $item->only('prefix', 'format');
            $item->update($data);
            audit('Perubahan format penomoran', ['lama' => $lama, 'baru' => $data]);
        } elseif ($jenis === 'pos') {
            $pos = isset($data['id']) ? PosJaga::findOrFail($data['id']) : new PosJaga;
            $pos->nama = $data['nama'];
            $pos->aktif = $request->boolean('aktif');
            if (! empty($data['pin'])) {
                $pos->pin_hash = Hash::make($data['pin']);
            }
            $pos->save();
            audit('Pengaturan pos jaga', ['pos_id' => $pos->id]);
        }

        return back()->with('sukses', 'Pengaturan berhasil disimpan.');
    }
}
