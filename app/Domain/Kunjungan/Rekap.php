<?php

namespace App\Domain\Kunjungan;

use App\Domain\Laporan\RekapLayanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class Rekap
{
    public function __invoke(Request $request, RekapLayanan $layanan): View|Response
    {
        $filter = $request->validate([
            'modul' => ['nullable', 'string', Rule::in(array_keys(RekapLayanan::MODUL))],
            'periode' => 'nullable|in:harian,bulanan,tahunan',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'kelompok' => 'nullable|in:kategori,keperluan,tujuan',
            'format' => 'nullable|in:pdf,xlsx',
        ]);
        $pilihan = $layanan->pilihan($request->user());
        $modul = $filter['modul'] ?? 'kunjungan';
        abort_unless(isset($pilihan[$modul]), 403);

        $periode = $filter['periode'] ?? 'harian';
        $tanggal = $filter['tanggal'] ?? Layanan::hari();
        $kelompok = $filter['kelompok'] ?? 'kategori';
        $waktu = CarbonImmutable::parse($tanggal, 'Asia/Makassar');
        [$awal, $akhir] = RekapLayanan::rentang($periode, $waktu);
        $ringkas = $request->user()->hanyaAgregat();
        $judul = $awal->translatedFormat(match ($periode) {
            'tahunan' => 'Y',
            'bulanan' => 'F Y',
            default => 'j F Y',
        });
        if ($modul === 'kunjungan') {
            $kepala = [ucfirst($kelompok), 'Kunjungan', 'Tunggu (mnt)', 'Layanan (mnt)', 'Terlewat', 'Nilai / 5'];
            [$baris, $tersembunyi] = $this->kunjungan($awal, $akhir, $kelompok, $ringkas);
            $survei = $ringkas || isset($filter['format']) ? null : $this->survei($awal, $akhir);
        } else {
            $kepala = ['Layanan', 'Status / arah', 'Acuan periode', 'Jumlah'];
            $sumber = $modul === 'ringkasan' ? $pilihan : [$modul => $pilihan[$modul]];
            [$baris, $tersembunyi] = $layanan->hitung($sumber, $awal, $akhir, $ringkas);
        }

        $kolomJumlah = $modul === 'kunjungan' ? 1 : 3;
        $jumlah = array_sum(array_column($baris, $kolomJumlah));
        $sebelum = $awal->subDay()->toDateString();
        $sesudah = $akhir->addDay()->toDateString();
        $data = compact('pilihan', 'modul', 'periode', 'tanggal', 'kelompok', 'judul', 'baris', 'kepala', 'tersembunyi', 'ringkas', 'kolomJumlah', 'jumlah', 'sebelum', 'sesudah') + ['survei' => $survei ?? null];

        return match ($filter['format'] ?? null) {
            'pdf' => Pdf::loadView('kunjungan.tabel', $data)->setPaper('a4', 'landscape')->download("$modul-$tanggal.pdf"),
            'xlsx' => Excel::download(new Ekspor([$kepala, ...$baris]), "$modul-$tanggal.xlsx"),
            default => view('kunjungan.laporan', $data),
        };
    }

    /**
     * Komentar bebas dapat memuat identitas, sehingga hanya disiapkan untuk pengelola layanan.
     *
     * @return array{aspek: array<string, ?float>, nilai: Collection<int, int>, komentar: Collection<int, object>}
     */
    private function survei(CarbonImmutable $awal, CarbonImmutable $akhir): array
    {
        $query = DB::table('survei_kepuasan as s')->join('kunjungan as k', 'k.id', '=', 's.kunjungan_id')
            ->whereNull('s.deleted_at')->whereNull('k.deleted_at')->whereBetween('k.waktu_masuk', [$awal->utc(), $akhir->utc()]);

        $rata = (clone $query)->selectRaw(collect(Survei::ASPEK)->keys()->map(fn (string $kolom): string => "avg(s.$kolom) as $kolom")->implode(', '))->first();

        return [
            'aspek' => array_map(fn (mixed $nilai): ?float => $nilai === null ? null : round((float) $nilai, 1), (array) $rata),
            'nilai' => (clone $query)->groupBy('s.nilai')->selectRaw('s.nilai, count(*) as jumlah')->pluck('jumlah', 'nilai'),
            'komentar' => $query->whereNotNull('s.komentar')->where('s.komentar', '!=', '')
                ->latest('s.id')->limit(20)->get(['s.nilai', 's.komentar', 's.created_at', 'k.kode', 'k.keperluan']),
        ];
    }

    /** @return array{list<array{string, int, ?float, ?float, ?int, ?float}>, bool} */
    private function kunjungan(CarbonImmutable $awal, CarbonImmutable $akhir, string $kelompok, bool $ringkas): array
    {
        $kunjungan = DB::table('kunjungan as k')->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')
            ->leftJoin('pegawai as g', 'g.id', '=', 'k.pegawai_tujuan_id')
            ->leftJoin('survei_kepuasan as s', function (JoinClause $join): void {
                $join->on('s.kunjungan_id', '=', 'k.id')->whereNull('s.deleted_at');
            })
            ->whereBetween('k.waktu_masuk', [$awal->utc(), $akhir->utc()])->whereNull('k.deleted_at')
            ->select(['k.id', 'k.keperluan', 'p.kategori', DB::raw('coalesce(g.nama, k.tujuan_lain) as tujuan'), 's.nilai'])
            ->selectRaw(($ringkas ? RekapLayanan::IDENTITAS : 'k.pengunjung_id').' as identitas')->get();
        $antrian = DB::table('antrian')->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->whereNull('deleted_at')->get(['kunjungan_id', 'status', 'created_at', 'mulai_layan', 'selesai_pada'])->groupBy('kunjungan_id');
        $baris = [];
        $tersembunyi = false;
        foreach ($kunjungan->groupBy($kelompok)->sortKeys() as $label => $grup) {
            if ($ringkas && $grup->keyBy('identitas')->count() < 5) {
                $tersembunyi = true;

                continue;
            }
            $nomor = $grup->flatMap(fn (object $k): array => $antrian->get($k->id, collect())->all());
            $pengunjung = $grup->pluck('identitas', 'id');
            $boleh = fn (Collection $data): bool => ! $ringkas || $data->pluck('kunjungan_id')->map(fn (int $id): string => (string) $pengunjung[$id])->unique()->count() >= 5;
            $terlewat = $nomor->where('status', 'terlewat');
            $nilai = $grup->whereNotNull('nilai');
            $baris[] = [
                (string) ($label ?: 'Tanpa tujuan'), $grup->count(),
                $boleh($nomor->whereNotNull('created_at')->whereNotNull('mulai_layan')) ? Layanan::durasi($nomor, 'created_at', 'mulai_layan') : null,
                $boleh($nomor->whereNotNull('mulai_layan')->whereNotNull('selesai_pada')) ? Layanan::durasi($nomor, 'mulai_layan', 'selesai_pada') : null,
                $boleh($terlewat) ? $terlewat->count() : null,
                $nilai->keyBy('identitas')->count() < ($ringkas ? 5 : 1) ? null : round($nilai->avg('nilai'), 2),
            ];
        }

        return [$baris, $tersembunyi];
    }
}
