<?php

namespace App\Http\Controllers;

use App\Domain\Integrasi\Sambungan;
use App\Domain\Kunjungan\Janji;
use App\Domain\Master\FormatNomor;
use App\Domain\Master\ImporMaster;
use App\Domain\Master\JamOperasional;
use App\Domain\Master\Perangkat;
use App\Domain\Master\PosJaga;
use App\Http\Requests\PengaturanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use SensitiveParameter;

class MasterController extends Controller
{
    public const IMPOR = ['unit_kerja' => 'Unit kerja', 'prodi' => 'Program studi', 'pegawai' => 'Pegawai', 'mahasiswa_alumni' => 'Mahasiswa dan alumni'];

    public const BAGIAN = ['jam' => 'Jam operasional', 'perangkat' => 'Perangkat buku tamu', 'pos' => 'Pos jaga', 'nomor' => 'Format penomoran', 'impor' => 'Impor Excel', 'integrasi' => 'Integrasi', 'aktivitas' => 'Aktivitas'];

    public function index(Request $request, Sambungan $sambungan): View
    {
        $bagian = $request->query('bagian', 'jam');
        abort_unless(is_string($bagian) && isset(self::BAGIAN[$bagian]), 404);

        return view('pengaturan', [
            'bagian' => $bagian,
            'jam' => JamOperasional::semua(),
            'jenisImpor' => self::IMPOR,
            'sambungan' => $sambungan->daftar(),
            'format' => FormatNomor::whereIn('jenis', ['legalisir', 'surat_masuk', 'surat_keluar', 'berita_acara'])->get(),
            'pos' => PosJaga::orderBy('nama')->get(),
            'perangkat' => Perangkat::where('jenis', 'kiosk')->orderBy('nama')->get(),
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
        if (in_array($jenis, ['integrasi', 'token', 'putus'], true)) {
            return redirect('/panel/pengaturan?bagian=integrasi')->with('sukses', $this->integrasi($jenis, $data['aplikasi'], $data['token'] ?? ''));
        }
        if ($jenis === 'nomor') {
            $item = FormatNomor::where('jenis', $data['jenis'])->firstOrFail();
            $lama = $item->only('prefix', 'format');
            $item->update($data);
            audit('Perubahan format penomoran', ['lama' => $lama, 'baru' => $data]);
        } elseif ($jenis === 'jam') {
            $lama = JamOperasional::semua();
            JamOperasional::simpan($request->jam());
            audit('Perubahan jam operasional', ['lama' => $lama, 'baru' => JamOperasional::semua()]);
            $terdampak = Janji::diLuarJam();

            return redirect('/panel/pengaturan?bagian=jam')->with('sukses', 'Jam operasional disimpan.'
                .($terdampak ? ' '.$terdampak.' booking mendatang berada di luar jam baru. Jadwalkan ulang di Booking kedatangan.' : ''));
        } elseif ($jenis === 'pos') {
            $pos = isset($data['id']) ? PosJaga::findOrFail($data['id']) : new PosJaga;
            $pos->nama = $data['nama'];
            $pos->aktif = $request->boolean('aktif');
            if (! empty($data['pin'])) {
                $pos->pin_hash = Hash::make($data['pin']);
            }
            $pos->save();
            audit('Pengaturan pos jaga', ['pos_id' => $pos->id]);
        } elseif ($jenis === 'perangkat') {
            $perangkat = isset($data['id']) ? Perangkat::where('jenis', 'kiosk')->findOrFail($data['id']) : new Perangkat(['jenis' => 'kiosk']);
            $kodeBaru = ! $perangkat->exists || $request->boolean('kode_baru');
            $perangkat->nama = $data['nama'];
            $perangkat->aktif = $kodeBaru || $request->boolean('aktif');
            $kode = $kodeBaru ? $perangkat->buatKode() : null;
            $perangkat->save();
            audit('Pengaturan perangkat buku tamu', ['perangkat_id' => $perangkat->id, 'aktif' => $perangkat->aktif, 'kode_baru' => $kodeBaru]);
            if ($kode) {
                return redirect('/panel/pengaturan?bagian=perangkat')->with('kode_perangkat', ['nama' => $perangkat->nama, 'kode' => $kode]);
            }
        }

        return back()->with('sukses', 'Pengaturan berhasil disimpan.');
    }

    private function integrasi(string $jenis, string $kode, #[SensitiveParameter] string $token): string
    {
        $sambungan = app(Sambungan::class);
        [$nama] = Sambungan::APLIKASI[$kode];
        if ($jenis === 'token') {
            return "$nama terhubung: ".$sambungan->hubungkan($kode, $token).'.';
        }
        if ($jenis === 'integrasi') {
            return "$nama: ".$sambungan->segarkan($kode).'.';
        }
        $sambungan->putuskan($kode);

        return "Token $nama dihapus. ".($sambungan->terhubung($kode) ? 'Sekarang dipakai token dari berkas .env server.' : 'Data yang sudah diambil tetap tersimpan.');
    }
}
