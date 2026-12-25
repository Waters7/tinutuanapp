<?php

namespace App\Domain\Kalender;

use App\Domain\Aset\Aset;
use App\Domain\Aset\KelolaPinjaman as K;
use App\Domain\Aset\Peminjaman;
use App\Domain\Kunjungan\Ekspor;
use App\Domain\Kunjungan\Janji;
use App\Domain\Laporan\UnduhData;
use App\Domain\Master\Prodi;
use App\Http\Requests\AgendaRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Symfony\Component\HttpFoundation\Response;

class Kalender
{
    private const KOLOM = ['judul', 'jenis', 'mulai', 'selesai', 'tutup_layanan', 'prodi_kode'];

    private function tanggal(Request $r): CarbonImmutable
    {
        $r->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        return CarbonImmutable::parse($r->input('tanggal'), K::ZONA)->startOfDay();
    }

    private function prodi(Request $r): ?string
    {
        return $r->validate(['prodi' => 'nullable|string|max:50|exists:prodi,kode'])['prodi'] ?? null;
    }

    public function index(Request $r): View
    {
        $r->validate([
            'jenis' => ['nullable', 'string', Rule::in(Aset::JENIS)],
            'lokasi' => 'nullable|string|max:255',
            'mode' => 'nullable|in:bulan,minggu',
            'tab' => 'nullable|in:akademik,ruangan',
        ]);
        $tanggal = $this->tanggal($r);
        $akademik = $r->input('tab') === 'akademik';
        $bulan = $akademik || $r->input('mode') === 'bulan';
        $awal = ($bulan ? $tanggal->startOfMonth() : $tanggal)->startOfWeek(1);
        $akhir = ($bulan ? $tanggal->endOfMonth() : $tanggal)->endOfWeek(0);
        $hari = CarbonPeriod::create($awal, $akhir)->toArray();
        $kodeProdi = $akademik ? $this->prodi($r) : null;
        $agenda = Agenda::untukProdi($kodeProdi)->where('mulai', '<=', $akhir->toDateString())
            ->where('selesai', '>=', $awal->toDateString())->orderBy('mulai')->orderBy('judul')->get();
        $prodi = $aset = $lokasi = $jadwal = $dekat = collect();
        if ($akademik) {
            $prodi = Prodi::orderBy('nama')->pluck('nama', 'kode');
            $dekat = Agenda::untukProdi($kodeProdi)->where('selesai', '>=', now(K::ZONA)->toDateString())
                ->orderBy('mulai')->orderBy('judul')->limit(10)->get();
        } else {
            $aset = Aset::where('aktif', true)->where('jenis', $r->input('jenis') ?: 'ruangan')
                ->when($r->filled('lokasi'), fn (Builder $q): Builder => $q->where('lokasi', $r->input('lokasi')))->orderBy('nama')->get();
            $lokasi = Aset::where('aktif', true)->distinct()->orderBy('lokasi')->pluck('lokasi');
            $jadwal = Peminjaman::terisi($awal->utc(), $akhir->utc())->whereIn('aset_id', $aset->modelKeys())
                ->orderBy('mulai')->get(['aset_id', 'mulai', 'selesai', 'keperluan', 'instansi', 'status'])
                ->groupBy(fn (Peminjaman $p): string => $p->aset_id.'-'.$p->mulai->setTimezone(K::ZONA)->toDateString());
        }
        $pinjam = $r->user()?->can('kelola pinjam');

        return view('aset.kalender', compact('tanggal', 'akademik', 'bulan', 'awal', 'akhir', 'hari', 'agenda', 'aset', 'lokasi', 'jadwal', 'dekat', 'pinjam', 'prodi', 'kodeProdi'));
    }

    public function ical(Request $r, ?string $kode = null): Response
    {
        $baris = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Poltekkes Manado//TINUTUAN//ID'];
        $tambah = function (string $id, string $mulai, string $akhir, string $judul, string $status = 'CONFIRMED') use (&$baris): void {
            $judul = str_replace(['\\', "\r", "\n", ',', ';'], ['\\\\', '', '\n', '\,', '\;'], $judul);
            array_push($baris, 'BEGIN:VEVENT', "UID:$id@tinutuan.poltekkes-manado.ac.id", 'DTSTAMP:'.gmdate('Ymd\THis\Z'),
                'DTSTART'.$mulai, 'DTEND'.$akhir, 'SUMMARY:'.$judul, 'STATUS:'.$status, 'END:VEVENT');
        };
        if ($kode !== null) {
            $aset = Aset::where('kode', $kode)->where('aktif', true)->firstOrFail();
            foreach (Peminjaman::terisi(now()->subYear(), now()->addYears(3))->where('aset_id', $aset->id)->get() as $p) {
                $tambah('pj-'.$p->id, $p->mulai->utc()->format(':Ymd\THis\Z'), $p->selesai->utc()->format(':Ymd\THis\Z'),
                    $p->keperluan.' · '.$p->instansi, $p->tentatif() ? 'TENTATIVE' : 'CONFIRMED');
            }
        } else {
            foreach (Agenda::untukProdi($this->prodi($r))->orderBy('mulai')->get() as $a) {
                $tambah('ag-'.$a->id, ';VALUE=DATE:'.str_replace('-', '', $a->mulai), ';VALUE=DATE:'.CarbonImmutable::parse($a->selesai)->addDay()->format('Ymd'), $a->judul);
            }
        }
        $baris[] = 'END:VCALENDAR';
        $isi = '';
        foreach ($baris as $teks) {
            while (strlen($teks) > 75) {
                $bagian = mb_strcut($teks, 0, 75, 'UTF-8');
                $isi .= $bagian."\r\n";
                $teks = ' '.substr($teks, strlen($bagian));
            }
            $isi .= $teks."\r\n";
        }

        return response($isi, 200, ['Content-Type' => 'text/calendar; charset=utf-8']);
    }

    public function semester(Request $r): Response
    {
        $tanggal = $this->tanggal($r);
        $awal = $tanggal->setDate($tanggal->year, $tanggal->month <= 6 ? 1 : 7, 1);
        $akhir = $awal->addMonths(6)->subDay();
        $kodeProdi = $this->prodi($r);
        $agenda = Agenda::untukProdi($kodeProdi)->where('mulai', '<=', $akhir->toDateString())
            ->where('selesai', '>=', $awal->toDateString())->orderBy('mulai')->get();

        return Pdf::loadView('aset.pdf', compact('agenda', 'awal', 'akhir', 'kodeProdi'))->download('kalender-semester.pdf');
    }

    public function kelola(Request $r, SinkronAgenda $sinkron): View|Response
    {
        $r->validate(['id' => 'nullable|integer', 'cari' => 'nullable|string|max:120', 'jenis' => ['nullable', Rule::in(array_keys(Agenda::WARNA))],
            'waktu' => 'nullable|in:mendatang,lewat,tutup']);
        $hari = now(K::ZONA)->toDateString();
        $agenda = Agenda::when($r->filled('cari'), fn (Builder $q): Builder => $q->where('judul', 'like', '%'.$r->input('cari').'%'))
            ->when($r->filled('jenis'), fn (Builder $q): Builder => $q->where('jenis', $r->input('jenis')))
            ->when($r->input('waktu') === 'mendatang', fn (Builder $q): Builder => $q->where('selesai', '>=', $hari))
            ->when($r->input('waktu') === 'lewat', fn (Builder $q): Builder => $q->where('selesai', '<', $hari))
            ->when($r->input('waktu') === 'tutup', fn (Builder $q): Builder => $q->where('memblokir_layanan', true))
            ->orderByDesc('mulai')->orderBy('judul');
        if ($r->query('format') === 'xlsx') {
            return UnduhData::xlsx('agenda', self::KOLOM, $agenda->limit(UnduhData::BATAS + 1)->get(), fn (Agenda $a): array => [
                $a->judul, $a->jenis, $a->mulai, $a->selesai, $a->memblokir_layanan ? 1 : 0, $a->prodi_kode,
            ]);
        }
        $agenda = $agenda->paginate(15)->withQueryString();
        $a = $r->filled('id') ? Agenda::findOrFail($r->integer('id')) : new Agenda;
        abort_unless($a->dapatDiubah(), 403);
        $prodi = Prodi::orderBy('nama')->pluck('nama', 'kode');

        $merah = LiburNasional::belumTerpasang()->count();

        return view('aset.agenda', compact('agenda', 'a', 'prodi', 'sinkron', 'merah'));
    }

    public function sinkron(SinkronAgenda $sinkron, string $sumber): RedirectResponse
    {
        $jumlah = $sinkron->jalankan($sumber);

        return to_route('kalender.kelola')->with('pesan', $jumlah.' agenda dari '.SinkronAgenda::SUMBER[$sumber].' berhasil diproses.');
    }

    public function libur(): RedirectResponse
    {
        $jumlah = LiburNasional::pasang();
        $terdampak = Janji::diLuarJam();

        return to_route('kalender.kelola', ['jenis' => 'libur'])->with('pesan', $jumlah.' tanggal merah dipasang.'
            .($terdampak ? ' '.$terdampak.' booking mendatang jatuh saat loket tutup. Jadwalkan ulang di Booking kedatangan.' : ''));
    }

    public function contoh(): Response
    {
        return Excel::download(new Ekspor([self::KOLOM]), 'templat-agenda.xlsx');
    }

    public function simpan(AgendaRequest $r): RedirectResponse
    {
        if ($r->hasFile('excel')) {
            [$jumlah, $dilewati] = $this->impor($r->file('excel'));

            return to_route('kalender.kelola')->with('pesan', "$jumlah agenda berhasil diimpor.".($dilewati ? " $dilewati agenda yang sudah ada dilewati." : ''));
        }

        $a = $r->filled('id') ? Agenda::findOrFail($r->integer('id')) : new Agenda;
        abort_unless($a->dapatDiubah(), 403);
        if ($r->boolean('hapus')) {
            $a->delete();
            audit('kalender.hapus', ['id' => $a->id]);
        } else {
            $a->fill($r->safe()->except('id'));
            $a->warna = $r->input('warna') ?: Agenda::WARNA[$a->jenis];
            $a->memblokir_layanan = $r->boolean('memblokir_layanan');
            $a->dibuat_oleh ??= $r->user()->id;
            $a->save();
        }

        return to_route('kalender.kelola')->with('pesan', 'Kalender diperbarui.');
    }

    /** @return array{int, int} Jumlah agenda baru dan agenda yang dilewati karena sudah ada. */
    private function impor(UploadedFile $berkas): array
    {
        try {
            $pembaca = (new Xlsx)->setReadDataOnly(true);
            $buku = $pembaca->load($berkas->path());
            $lembar = $buku->getActiveSheet();
            $baris = $lembar->rangeToArray('A1:F'.$lembar->getHighestDataRow(), null, false, false);
            $buku->disconnectWorksheets();
        } catch (Exception|\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
            throw ValidationException::withMessages(['excel' => 'Berkas tidak dapat dibaca. Gunakan format XLSX sesuai templat.']);
        }
        $kepala = array_map(fn (mixed $v): string => str_replace(' ', '_', strtolower(trim((string) $v))), array_shift($baris));
        if ($kepala !== self::KOLOM) {
            throw ValidationException::withMessages(['excel' => 'Judul kolom belum sesuai. Gunakan templat agenda.']);
        }

        return DB::transaction(function () use ($baris): array {
            $jumlah = $dilewati = 0;
            foreach ($baris as $index => $row) {
                if (collect($row)->every(fn (mixed $isi): bool => blank($isi))) {
                    continue;
                }
                [$judul, $jenis, $mulai, $selesai, $blokir, $prodi] = $row;
                $tanggal = fn (mixed $nilai): mixed => is_numeric($nilai) ? Date::excelToDateTimeObject($nilai)->format('Y-m-d') : $nilai;
                $cek = Validator::make([
                    'judul' => $judul, 'jenis' => $jenis, 'mulai' => $tanggal($mulai), 'selesai' => $tanggal($selesai),
                    'prodi_kode' => filled($prodi) ? trim((string) $prodi) : null, 'memblokir_layanan' => $blokir ?? false,
                ], Agenda::aturan());
                if ($cek->fails()) {
                    throw ValidationException::withMessages(['excel' => 'Baris '.($index + 2).' · '.$cek->errors()->first()]);
                }
                $data = $cek->validated();
                if (Agenda::where(['judul' => $data['judul'], 'jenis' => $data['jenis'], 'mulai' => $data['mulai'], 'selesai' => $data['selesai'], 'prodi_kode' => $data['prodi_kode']])->exists()) {
                    $dilewati++;

                    continue;
                }
                Agenda::create($data + ['warna' => Agenda::WARNA[$jenis], 'sumber' => 'impor', 'dibuat_oleh' => auth()->id()]);
                $jumlah++;
            }
            if ($jumlah + $dilewati === 0) {
                throw ValidationException::withMessages(['excel' => 'Isi minimal satu baris agenda.']);
            }

            return [$jumlah, $dilewati];
        });
    }
}
