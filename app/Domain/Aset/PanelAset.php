<?php

namespace App\Domain\Aset;

use App\Domain\Laporan\UnduhData;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PanelAset
{
    /**
     * @param  Collection<int, Peminjaman>  $daftar
     * @return array<int, string|null>
     */
    private function daftarBentrok(Collection $daftar): array
    {
        if ($daftar->isEmpty()) {
            return [];
        }
        $terisi = Peminjaman::terisi($daftar->min('mulai'), $daftar->max('selesai'))
            ->whereIn('aset_id', $daftar->pluck('aset_id')->unique())
            ->get(['id', 'kode', 'aset_id', 'mulai', 'selesai'])
            ->groupBy(fn (Peminjaman $p): string => $p->kunciJadwal());
        $konflik = [];
        foreach ($daftar as $item) {
            $lain = $terisi->get($item->kunciJadwal(), collect())->where('id', '!=', $item->id);
            $konflik[$item->id] = KelolaPinjaman::kodeBentrok($item->aset, $item->mulai, $item->selesai, $lain);
        }

        return $konflik;
    }

    public function index(Request $r)
    {
        $user = $r->user();
        $semuaAset = $user->hasAnyRole(['admin_umum', 'super_admin']);
        $petugasAset = $semuaAset || $user->hasRole('unit_bisnis');
        $data = Peminjaman::with(['aset', 'tagihan'])->latest('id');
        if (! $semuaAset) {
            $jenis = DB::table('penyetuju_aset')->where('user_id', $user->id)->pluck('jenis');
            $data->where(function ($q) use ($jenis, $user) {
                $q->whereHas('aset', fn ($a) => $a->whereIn('jenis', $jenis));
                if ($user->hasRole('unit_bisnis')) {
                    $q->orWhere('jenis', 'sewa');
                }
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
        $grup = [
            'Menunggu' => (clone $data)->whereIn('status', [Status::Diajukan, Status::Diverifikasi]),
            'Disetujui' => (clone $data)->where('status', Status::Disetujui),
            'Sedang dipakai' => (clone $data)->where('status', Status::Dipakai),
            'Belum kembali' => (clone $data)->where('status', Status::Dipakai)->where('selesai', '<', now()),
            'Selesai' => (clone $data)->where('status', Status::Dikembalikan),
            'Ditolak' => (clone $data)->whereIn('status', [Status::Ditolak, Status::Batal]),
        ];
        $kelompok = array_map(fn (Builder $q): int => $q->count(), $grup);
        $tab = $r->input('tab');
        if (! is_string($tab) || ! isset($grup[$tab])) {
            $tab = array_key_first(array_filter($kelompok)) ?? 'Menunggu';
        }
        if ($r->query('format') === 'xlsx') {
            return UnduhData::xlsx('peminjaman', ['Kode', 'Jenis', 'Aset', 'Pemohon', 'Instansi', 'Keperluan', 'Peserta', 'Mulai (WITA)', 'Selesai (WITA)', 'Status', 'Alasan', 'Tagihan', 'Status bayar'],
                (clone $grup[$tab])->limit(UnduhData::BATAS + 1)->get(), fn (Peminjaman $p): array => [
                    $p->kode, UnduhData::label($p->jenis), $p->aset->nama, $p->pemohon, $p->instansi, $p->keperluan, $p->jumlah_peserta,
                    UnduhData::waktu($p->mulai), UnduhData::waktu($p->selesai), UnduhData::label($p->status->value), $p->alasan, $p->tagihan?->jumlah, UnduhData::label($p->tagihan?->status),
                ]);
        }
        $daftar = (clone $grup[$tab])->paginate(25)->withQueryString();
        $konflik = $r->has('kode') ? [] : $this->daftarBentrok($daftar->getCollection());
        $p = $r->filled('pilih') ? (clone $grup[$tab])->find($r->integer('pilih')) : null;
        $p ??= $daftar->first();
        $aksi = array_filter(['verifikasi', 'setujui', 'bayar', 'pakai'], fn ($a) => $p && KelolaPinjaman::boleh($user, $p, $a));
        $pengembalian = $petugasAset && $p?->status === Status::Dikembalikan
            ? DB::table('pengembalian')->where('peminjaman_id', $p->id)->whereNull('deleted_at')->first()
            : null;

        return view('aset.panel', compact('kelompok', 'tab', 'daftar', 'p', 'aksi', 'petugasAset', 'pengembalian', 'konflik'));
    }

    public function proses(ProsesRequest $r, int $id)
    {
        $data = $r->validated();
        KelolaPinjaman::proses($id, $data['aksi'], $data);

        return redirect('/panel/peminjaman?q='.urlencode(Peminjaman::findOrFail($id)->kode))->with('success', 'Status diperbarui.');
    }

    public function master(Request $r)
    {
        $r->validate(['id' => 'nullable|integer', 'q' => 'nullable|string|max:100', 'jenis' => ['nullable', Rule::in(Aset::JENIS)], 'keadaan' => 'nullable|in:aktif,nonaktif']);
        $daftar = Aset::with('tarif')->withCount(['peminjaman as dipakai' => fn (Builder $q) => $q->where('status', Status::Dipakai)])
            ->when($r->filled('jenis'), fn (Builder $q) => $q->where('jenis', $r->input('jenis')))
            ->when($r->filled('keadaan'), fn (Builder $q) => $q->where('aktif', $r->input('keadaan') === 'aktif'))
            ->when($r->filled('q'), function (Builder $q) use ($r): void {
                $cari = '%'.$r->input('q').'%';
                $q->where(fn (Builder $q) => $q->whereLike('kode', $cari)->orWhereLike('nama', $cari)->orWhereLike('lokasi', $cari));
            })->orderBy('jenis')->orderBy('nama')->get();
        if ($r->query('format') === 'xlsx') {
            return UnduhData::xlsx('aset', ['Kode', 'Nama', 'Jenis', 'Lokasi', 'Kapasitas', 'Jumlah unit', 'Sedang dipakai', 'Aktif', 'Bisa dipinjam', 'Bisa disewa', 'Tarif', 'Satuan', 'Dasar penetapan'],
                $daftar, fn (Aset $a): array => [
                    $a->kode, $a->nama, UnduhData::label($a->jenis), $a->lokasi, $a->kapasitas, $a->unit_jumlah, $a->dipakai, $a->aktif ? 'Ya' : 'Tidak',
                    $a->bisa_dipinjam ? 'Ya' : 'Tidak', $a->bisa_disewa ? 'Ya' : 'Tidak', $a->tarif?->harga, $a->tarif?->satuan, $a->tarif?->dasar_penetapan,
                ]);
        }
        $a = Aset::with('tarif')->find($r->integer('id')) ?? new Aset;
        $pemakaian = $a->exists ? DB::table('peminjaman as p')->leftJoin('pengembalian as b', fn ($j) => $j->on('b.peminjaman_id', '=', 'p.id')->whereNull('b.deleted_at'))
            ->where('p.aset_id', $a->id)->whereNull('p.deleted_at')->whereIn('p.status', [Status::Dipakai->value, Status::Dikembalikan->value])
            ->latest('p.mulai')->limit(10)->get(['p.kode', 'p.pemohon', 'p.instansi', 'p.mulai', 'p.status', 'b.kondisi', 'b.catatan', 'b.km_akhir']) : collect();
        $pejabat = User::role('pejabat_penyetuju')->get();
        $tugas = DB::table('penyetuju_aset')->get()->groupBy('jenis');
        $bolehMenugaskan = $r->user()->hasRole('super_admin');

        return view('aset.master', compact('daftar', 'a', 'pemakaian', 'pejabat', 'tugas', 'bolehMenugaskan'));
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
            'harga' => 'nullable|integer|min:1|max:99999999999',
            'satuan' => 'required|in:jam,hari', 'dasar_penetapan' => 'required_with:harga|nullable|string|max:250',
        ]);
        DB::transaction(function () use ($r, $a, $d) {
            $a->fill($r->only('kode', 'nama', 'lokasi', 'jenis', 'kapasitas', 'unit_jumlah'));
            foreach (['aktif', 'bisa_disewa', 'bisa_dipinjam', 'tanya_kapasitas'] as $flag) {
                $a->$flag = $r->boolean($flag);
            }
            if ($r->hasFile('foto')) {
                $a->foto_path = unggah($d['foto'], 'aset');
            }
            $a->save();
            if ($a->bisa_disewa && isset($d['harga'])) {
                $a->tarif()->updateOrCreate([], $r->only('harga', 'satuan', 'dasar_penetapan'));
            }
            audit('aset.simpan', ['kode' => $a->kode]);
        });

        return redirect()->route('aset.master')->with('success', 'Aset disimpan.');
    }
}
