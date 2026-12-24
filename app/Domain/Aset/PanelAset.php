<?php

namespace App\Domain\Aset;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PanelAset
{
    public function index(Request $r)
    {
        $user = $r->user();
        $petugasAset = $user->hasAnyRole(['admin_umum', 'super_admin']);
        $data = Peminjaman::with(['aset', 'tagihan'])->latest('id');
        if (! $petugasAset) {
            $jenis = DB::table('penyetuju_aset')->where('user_id', $user->id)->pluck('jenis');
            $data->where(function ($q) use ($jenis, $user) {
                $q->whereHas('aset', fn ($a) => $a->whereIn('jenis', $jenis));
                if ($user->hasRole('keuangan')) {
                    $q->orWhereHas('tagihan');
                }
            });
        }
        if ($r->has('kode')) {
            abort_unless($petugasAset, 403);
            $r->validate(['kode' => 'required|string|max:100']);
            $data->where('kode', $r->string('kode')->trim()->upper()->toString())
                ->whereIn('status', [Status::Disetujui, Status::Dipakai])
                ->where(fn ($q) => $q->where('jenis', 'pinjam')
                    ->orWhereHas('tagihan', fn ($tagihan) => $tagihan->where('status', 'terverifikasi')));
        } elseif ($r->filled('q')) {
            $cari = '%'.$r->string('q').'%';
            $data->where(fn ($q) => $q->whereLike('kode', $cari)->orWhereLike('pemohon', $cari)
                ->orWhereHas('aset', fn ($a) => $a->whereLike('nama', $cari)));
        }
        $semua = $data->get();
        $kelompok = [
            'Menunggu' => $semua->filter->tentatif(), 'Disetujui' => $semua->where('status', Status::Disetujui),
            'Sedang dipakai' => $semua->where('status', Status::Dipakai), 'Belum kembali' => $semua->filter->terlambat(),
            'Selesai' => $semua->where('status', Status::Dikembalikan), 'Ditolak' => $semua->whereIn('status', [Status::Ditolak, Status::Batal]),
        ];
        $tab = $r->input('tab') ?? collect($kelompok)->filter(fn ($g) => $g->count())->keys()->first() ?? 'Menunggu';
        $daftar = $kelompok[$tab] ?? collect();
        $p = $daftar->firstWhere('id', $r->integer('pilih')) ?? $daftar->first();
        $aksi = array_filter(['verifikasi', 'setujui', 'bayar'], fn ($a) => $p && KelolaPinjaman::boleh($user, $p, $a));

        return view('aset.panel', compact('kelompok', 'tab', 'daftar', 'p', 'aksi', 'petugasAset'));
    }

    public function proses(ProsesRequest $r, int $id)
    {
        $data = $r->validated();
        KelolaPinjaman::proses($id, $data['aksi'], $data);

        return redirect('/panel/peminjaman?q='.urlencode(Peminjaman::findOrFail($id)->kode))->with('success', 'Status diperbarui.');
    }

    public function master(Request $r)
    {
        $daftar = Aset::with('tarif')->get();
        $a = $daftar->find($r->integer('id')) ?? new Aset;
        $pejabat = User::role('pejabat_penyetuju')->get();
        $tugas = DB::table('penyetuju_aset')->get()->groupBy('jenis');
        $bolehMenugaskan = $r->user()->hasRole('super_admin');

        return view('aset.master', compact('daftar', 'a', 'pejabat', 'tugas', 'bolehMenugaskan'));
    }

    public function simpan(Request $r)
    {
        if ($r->has('penugasan')) {
            abort_unless($r->user()->hasRole('super_admin'), 403);
            $ids = User::role('pejabat_penyetuju')->pluck('id');
            DB::transaction(function () use ($r, $ids) {
                foreach (Aset::JENIS as $jenis) {
                    DB::table('penyetuju_aset')->where('jenis', $jenis)->delete();
                    foreach ($ids->intersect($r->array($jenis)) as $id) {
                        DB::table('penyetuju_aset')->insert(['jenis' => $jenis, 'user_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
                audit('aset.penyetuju');
            });

            return back()->with('success', 'Penugasan diperbarui.');
        }
        $a = $r->filled('id') ? Aset::findOrFail($r->integer('id')) : new Aset;
        $r->merge(['bisa_disewa' => $r->boolean('bisa_disewa') ? 1 : 0]);
        $d = $r->validate([
            'kode' => ['required', 'alpha_dash:ascii', 'max:30', Rule::unique('aset')->ignore($a)],
            'nama' => 'required|string|max:150', 'lokasi' => 'required|string|max:150', 'jenis' => ['required', Rule::in(Aset::JENIS)],
            'kapasitas' => 'nullable|integer|min:1|max:99999', 'unit_jumlah' => 'required|integer|min:1|max:9999',
            'foto' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240',
            'harga' => 'required_if:bisa_disewa,1|nullable|integer|min:1|max:99999999999',
            'satuan' => 'required|in:jam,hari', 'dasar_penetapan' => 'required_if:bisa_disewa,1|nullable|string|max:250',
        ]);
        DB::transaction(function () use ($r, $a, $d) {
            $a->fill($r->only('kode', 'nama', 'lokasi', 'jenis', 'kapasitas', 'unit_jumlah'));
            foreach (['aktif', 'bisa_disewa', 'bisa_dipinjam'] as $flag) {
                $a->$flag = $r->boolean($flag);
            }
            if ($r->hasFile('foto')) {
                $a->foto_path = unggah($d['foto'], 'aset');
            }
            $a->save();
            if ($a->bisa_disewa) {
                $a->tarif()->updateOrCreate([], $r->only('harga', 'satuan', 'dasar_penetapan'));
            }
            audit('aset.simpan', ['kode' => $a->kode]);
        });

        return redirect('/panel/aset')->with('success', 'Aset disimpan.');
    }
}
