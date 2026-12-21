<?php

namespace App\Domain\Kunjungan;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class Rekap
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'periode' => 'nullable|in:harian,bulanan,tahunan',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'kelompok' => 'nullable|in:kategori,keperluan,tujuan',
            'format' => 'nullable|in:pdf,xlsx',
        ]);
        $periode = $request->periode ?: 'harian';
        $tanggal = $request->tanggal ?: Layanan::hari();
        $kelompok = $request->kelompok ?: 'kategori';
        $waktu = CarbonImmutable::parse($tanggal, 'Asia/Makassar');
        [$awal,$akhir] = match ($periode) {
            'tahunan' => [$waktu->startOfYear(), $waktu->endOfYear()],
            'bulanan' => [$waktu->startOfMonth(), $waktu->endOfMonth()],
            default => [$waktu->startOfDay(), $waktu->endOfDay()],
        };
        $ringkas = $request->user()->hasRole('pimpinan') && ! $request->user()->hasAnyRole(['admin_layanan', 'super_admin']);
        $judul = ucfirst($periode).' · '.$awal->format('d/m/Y').' – '.$akhir->format('d/m/Y');
        $kunjungan = DB::table('kunjungan as k')->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')
            ->leftJoin('pegawai as g', 'g.id', '=', 'k.pegawai_tujuan_id')
            ->leftJoin('survei_kepuasan as s', 's.kunjungan_id', '=', 'k.id')
            ->whereBetween('k.waktu_masuk', [$awal->utc(), $akhir->utc()])->whereNull('k.deleted_at')
            ->get(['k.id', 'k.keperluan', 'p.kategori', 'g.nama as tujuan', 's.nilai']);
        $antrian = DB::table('antrian')->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->whereNull('deleted_at')->get()->groupBy('kunjungan_id');
        $kepala = [ucfirst($kelompok), 'Kunjungan', 'Tunggu (mnt)', 'Layanan (mnt)', 'Terlewat', 'Nilai / 5'];
        $baris = [];
        $tersembunyi = false;
        foreach ($kunjungan->groupBy($kelompok)->sortKeys() as $label => $grup) {
            if ($ringkas && $grup->count() < 5) {
                $tersembunyi = true;

                continue;
            }
            $a = $grup->flatMap(fn ($k) => $antrian->get($k->id, collect())->all());
            $terlewat = $a->where('status', 'terlewat')->count();
            $nilai = $grup->whereNotNull('nilai');
            $baris[] = [
                $label ?: 'Tanpa tujuan', $grup->count(),
                $ringkas && $a->whereNotNull('mulai_layan')->count() < 5 ? null : Layanan::durasi($a, 'created_at', 'mulai_layan'),
                $ringkas && $a->whereNotNull('selesai_pada')->count() < 5 ? null : Layanan::durasi($a, 'mulai_layan', 'selesai_pada'),
                $ringkas && $terlewat < 5 ? null : $terlewat,
                $nilai->count() < ($ringkas ? 5 : 1) ? null : round($nilai->avg('nilai'), 2),
            ];
        }
        $data = compact('periode', 'tanggal', 'kelompok', 'judul', 'baris', 'kepala', 'tersembunyi', 'ringkas');

        return match ($request->format) {
            'pdf' => Pdf::loadView('kunjungan.tabel', $data)->setPaper('a4', 'landscape')->download("kunjungan-$tanggal.pdf"),
            'xlsx' => Excel::download(new Ekspor([$kepala, ...$baris]), "kunjungan-$tanggal.xlsx"),
            default => view('kunjungan.laporan', $data)
        };
    }
}
