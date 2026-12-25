<?php

namespace App\Domain\Kunjungan;

use App\Domain\Aset\KelolaPinjaman;
use App\Domain\Aset\Peminjaman;
use App\Domain\Aset\Status;
use App\Domain\Laporan\UnduhData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PanelKunjungan
{
    public function display()
    {
        $terakhir = DB::table('panggilan')->max('id') ?? 0;

        return view('kunjungan.display', $this->ringkasan() + compact('terakhir'));
    }

    public function status(Request $r)
    {
        $panggilan = DB::table('panggilan as p')->join('antrian as a', 'a.id', '=', 'p.antrian_id')
            ->where('a.tanggal', Layanan::hari())->where('p.id', '>', $r->integer('setelah'))
            ->orderBy('p.id')->limit(50)->get(['p.id', 'p.pesan'])->map(fn ($p) => json_decode($p->pesan, true) + ['id' => $p->id]);

        return response()->json($this->ringkasan() + compact('panggilan'))->header('Cache-Control', 'no-store');
    }

    private function ringkasan(): array
    {
        $agenda = DB::table('kalender_akademik')->whereNull('deleted_at')->where('selesai', '>=', Layanan::hari())
            ->orderBy('mulai')->limit(3)->get(['mulai', 'judul']);
        $aktif = Layanan::hariIni()->join('loket', 'loket.id', '=', 'antrian.loket_id')->whereIn('status', ['dipanggil', 'dilayani'])
            ->latest('dipanggil_pada')->latest('antrian.updated_at')->first(['kode_tampil', 'loket.nama']);

        $hari = now(KelolaPinjaman::ZONA)->toImmutable();
        $kegiatan = Peminjaman::query()->join('aset', 'aset.id', '=', 'peminjaman.aset_id')
            ->where('aset.aktif', true)->where('aset.jenis', 'ruangan')
            ->whereIn('peminjaman.status', [Status::Disetujui, Status::Dipakai])
            ->whereBetween('peminjaman.mulai', [$hari->startOfDay()->utc(), $hari->endOfDay()->utc()])
            ->where('peminjaman.selesai', '>', $hari->utc())
            ->orderBy('peminjaman.mulai')->orderBy('aset.nama')
            ->get(['peminjaman.mulai', 'peminjaman.selesai', 'peminjaman.keperluan', 'aset.nama as ruangan'])
            ->map(fn (Peminjaman $jadwal): array => [
                'jam' => $jadwal->mulai->setTimezone(KelolaPinjaman::ZONA)->format('H.i').'–'.$jadwal->selesai->setTimezone(KelolaPinjaman::ZONA)->format('H.i'),
                'ruangan' => $jadwal->ruangan,
                'judul' => $jadwal->keperluan,
            ]);

        return Layanan::status() + compact('agenda', 'aktif', 'kegiatan');
    }

    private function pilihan(Request $r)
    {
        return DB::table('loket')->where('aktif', 1)
            ->when(! $r->user()->mengelolaSemuaLoket(), fn ($q) => $q->where('id', $r->user()->loket_id))
            ->orderBy('id')->get();
    }

    public function loket(Request $r)
    {
        $pilihan = $this->pilihan($r);
        $loket = $pilihan->firstWhere('id', $r->integer('id', $pilihan->first()?->id ?? 0));
        abort_unless($loket, 403, 'Belum ada loket yang ditugaskan.');
        $daftar = Layanan::hariIni($loket->id)->join('kunjungan as k', 'k.id', '=', 'antrian.kunjungan_id')
            ->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')->leftJoin('booking as b', 'b.id', '=', 'k.booking_id')->orderBy('antrian.id')
            ->get(['antrian.*', 'p.kategori', 'k.keperluan', 'b.jadwal_final']);
        $aktif = $daftar->whereIn('status', ['dipanggil', 'dilayani'])->first();
        $menunggu = $daftar->where('status', 'menunggu');
        $terlewat = $daftar->where('status', 'terlewat')->whereNotIn('id', $daftar->pluck('pengganti_dari_id')->filter());
        $suara = DB::table('suara_loket')->where('loket_id', $loket->id)->first();
        $jenis = DB::table('jenis_layanan')->where('loket_id', $loket->id)->value('nama');
        $layananLain = DB::table('jenis_layanan as j')->join('loket as l', 'l.id', '=', 'j.loket_id')->where('l.aktif', 1)
            ->where('l.id', '!=', $loket->id)->orderBy('l.id')->get(['j.id', 'j.nama', 'l.nama as loket']);

        return view($r->boolean('ringkas') ? 'kunjungan.daftar-antrian' : 'kunjungan.loket', compact('loket', 'pilihan', 'aktif', 'menunggu', 'terlewat', 'suara', 'jenis', 'layananLain'));
    }

    public function panggil(Request $r)
    {
        $r->validate(['id' => 'required|integer', 'aksi' => 'required|in:berikut,ulang,mulai,lewati,selesai,lagi,dahulukan,simpan,alihkan', 'kecepatan' => 'required|in:0.8,0.95,1.15', 'nomor' => 'nullable|integer', 'lagi' => 'nullable|integer',
            'tujuan' => 'exclude_unless:aksi,alihkan|required|integer|exists:jenis_layanan,id'], ['tujuan.required' => 'Pilih layanan tujuan terlebih dahulu.']);
        abort_unless($this->pilihan($r)->contains('id', $r->id), 403);
        if ($r->aksi === 'alihkan') {
            $kode = Layanan::alihkan($r->integer('id'), $r->integer('nomor'), $r->integer('tujuan'));

            return redirect('/panel/loket?id='.$r->integer('id'))->with('pesan', 'Pengunjung diteruskan dengan nomor '.$kode.'.');
        }
        Layanan::loket($r->integer('id'), $r->aksi, $r->integer(in_array($r->aksi, ['lagi', 'dahulukan'], true) ? 'lagi' : 'nomor') ?: null, [
            'bel' => $r->boolean('bel'), 'dua' => $r->boolean('dua'), 'kecepatan' => (float) $r->kecepatan,
        ]);

        return redirect('/panel/loket?id='.$r->integer('id'));
    }

    public function booking(Request $r)
    {
        $r->validate([
            'pilih' => 'nullable|integer|min:1', 'cari' => 'nullable|string|max:100',
            'status' => 'nullable|in:menunggu,disetujui,dijadwalkan_ulang,ditolak,dibatalkan,hadir', 'tanggal' => 'nullable|date_format:Y-m-d',
        ]);
        $kelola = $r->user()->hasAnyRole(['super_admin', 'admin_layanan']);
        $data = DB::table('booking as b')->join('pengunjung as p', 'p.id', '=', 'b.pengunjung_id')
            ->leftJoin('pegawai as g', 'g.id', '=', 'b.pegawai_tujuan_id')
            ->leftJoin('jenis_layanan as j', 'j.id', '=', 'b.jenis_layanan_id')->whereNull('b.deleted_at')
            ->when(! $kelola, fn ($q) => $q->where('b.pegawai_tujuan_id', $r->user()->saringanPegawai()))
            ->when($r->filled('pilih'), fn ($q) => $q->where('b.id', $r->integer('pilih')))
            ->when($r->filled('cari'), function ($q) use ($r): void {
                $kata = '%'.$r->string('cari')->toString().'%';
                $q->where(fn ($cari) => $cari->whereLike('b.kode', $kata)->orWhereLike('p.nama', $kata)->orWhereLike('g.nama', $kata)->orWhereLike('j.nama', $kata)->orWhereLike('b.tujuan_lain', $kata));
            })
            ->when($r->filled('status'), fn ($q) => $q->where('b.status', $r->string('status')->toString()))
            ->when($r->filled('tanggal'), fn ($q) => $this->padaTanggal($q, DB::raw('coalesce(b.jadwal_final, b.jadwal_usulan)'), $r->input('tanggal')))
            ->select(['b.*', 'p.nama', 'p.kategori', 'p.instansi', 'p.no_wa'])->selectRaw('coalesce(g.nama, j.nama, b.tujuan_lain) as tujuan')->latest('b.id');
        if ($r->query('format') === 'xlsx') {
            return UnduhData::xlsx('booking', ['Kode', 'Pemohon', 'Kategori', 'Instansi', 'WhatsApp', 'Tujuan', 'Keperluan', 'Usulan jadwal (WITA)', 'Jadwal (WITA)', 'Status', 'Alasan'],
                $data->limit(UnduhData::BATAS + 1)->get(), fn (object $b): array => [
                    $b->kode, $b->nama, UnduhData::label($b->kategori), $b->instansi, $kelola ? $b->no_wa : null, $b->tujuan, $b->keperluan,
                    UnduhData::waktu($b->jadwal_usulan), UnduhData::waktu($b->jadwal_final ?? $b->jadwal_usulan), UnduhData::label($b->status), $b->alasan,
                ]);
        }
        $data = $data->paginate(20)->withQueryString();

        return view('kunjungan.panel-booking', compact('kelola', 'data'));
    }

    public function kunjungan(Request $r)
    {
        $r->validate(['cari' => 'nullable|string|max:100', 'status' => 'nullable|in:berkunjung', 'tanggal' => 'nullable|date_format:Y-m-d']);
        $vip = $r->user()->hasAnyRole(['resepsionis', 'super_admin']);
        $awal = now('Asia/Makassar')->startOfDay()->utc();
        $berkunjung = DB::table('kunjungan')->whereNull('deleted_at')->whereNull('waktu_keluar')->where('waktu_masuk', '>=', $awal)->count();
        $data = DB::table('kunjungan as k')->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')
            ->leftJoin('pegawai as g', 'g.id', '=', 'k.pegawai_tujuan_id')->whereNull('k.deleted_at')
            ->when($r->filled('status'), fn ($q) => $q->whereNull('k.waktu_keluar')->where('k.waktu_masuk', '>=', $awal))
            ->when($r->filled('tanggal'), fn ($q) => $this->padaTanggal($q, 'k.waktu_masuk', $r->input('tanggal')))
            ->when($r->filled('cari'), function ($q) use ($r) {
                $kata = '%'.$r->string('cari')->toString().'%';
                $q->where(fn ($q) => $q->where('p.nama', 'like', $kata)->orWhere('k.kode', 'like', $kata)->orWhere('p.nim', 'like', $kata));
            })->select(['k.*', 'p.nama', 'p.nim', 'p.kategori', DB::raw('coalesce(g.nama, k.tujuan_lain) as tujuan')])
            ->selectSub(DB::table('antrian')->whereColumn('kunjungan_id', 'k.id')->whereNull('deleted_at')
                ->whereIn('status', StatusAntrian::AKTIF)->selectRaw('max(kode_tampil)'), 'nomor_aktif')
            ->latest('k.id');
        if ($r->query('format') === 'xlsx') {
            return UnduhData::xlsx('kunjungan', ['Kode', 'Nama', 'Kategori', 'NIM', 'Instansi', 'Keperluan', 'Tujuan', 'VIP', 'Masuk (WITA)', 'Keluar (WITA)'],
                $data->addSelect('p.instansi')->limit(UnduhData::BATAS + 1)->get(), fn (object $k): array => [
                    $k->kode, $k->nama, UnduhData::label($k->kategori), $k->nim, $k->instansi, $k->keperluan, $k->tujuan,
                    $k->is_vip ? 'Ya' : 'Tidak', UnduhData::waktu($k->waktu_masuk), UnduhData::waktu($k->waktu_keluar),
                ]);
        }
        $data = $data->paginate(25)->withQueryString();

        return view('kunjungan.panel-kunjungan', compact('vip', 'data', 'berkunjung'));
    }

    private function padaTanggal(Builder $query, string|Expression $kolom, string $tanggal): Builder
    {
        $hari = CarbonImmutable::parse($tanggal, 'Asia/Makassar');

        return $query->where($kolom, '>=', $hari->utc())->where($kolom, '<', $hari->addDay()->utc());
    }
}
