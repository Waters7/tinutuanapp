<?php

namespace App\Domain\Kalender;

use App\Domain\Aset\Aset;
use App\Domain\Aset\KelolaPinjaman as K;
use App\Domain\Aset\Peminjaman;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class Kalender
{
    private function tanggal(Request $r): CarbonImmutable
    {
        $r->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        return CarbonImmutable::parse($r->input('tanggal'), K::ZONA)->startOfDay();
    }

    public function index(Request $r)
    {
        $tanggal = $this->tanggal($r);
        $akademik = $r->input('tab') === 'akademik';
        $bulan = $akademik || $r->input('mode') === 'bulan';
        $awal = ($bulan ? $tanggal->startOfMonth() : $tanggal)->startOfWeek(1);
        $akhir = ($bulan ? $tanggal->endOfMonth() : $tanggal)->endOfWeek(0);
        $hari = CarbonPeriod::create($awal, $akhir)->toArray();
        $agenda = Agenda::where('mulai', '<=', $akhir->toDateString())->where('selesai', '>=', $awal->toDateString())->orderBy('mulai')->get();
        $aset = Aset::where('aktif', true)->where('jenis', $r->string('jenis', 'ruangan')->toString())
            ->when($r->filled('lokasi'), fn ($q) => $q->where('lokasi', $r->string('lokasi')->toString()))->get();
        $lokasi = Aset::where('aktif', true)->distinct()->pluck('lokasi');
        $jadwal = Peminjaman::terisi($awal->utc(), $akhir->utc())->whereIn('aset_id', $aset->modelKeys())
            ->orderBy('mulai')->get(['aset_id', 'mulai', 'selesai', 'keperluan', 'instansi', 'status'])
            ->groupBy(fn ($p) => $p->aset_id.'-'.$p->mulai->setTimezone(K::ZONA)->toDateString());
        $dekat = Agenda::where('selesai', '>=', now(K::ZONA)->toDateString())->orderBy('mulai')->limit(10)->get();
        $pinjam = auth()->user()?->hasAnyRole(['pegawai', 'super_admin']);

        return view('aset.kalender', compact('tanggal', 'akademik', 'bulan', 'awal', 'akhir', 'hari', 'agenda', 'aset', 'lokasi', 'jadwal', 'dekat', 'pinjam'));
    }

    public function ical(?string $kode = null)
    {
        $baris = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Poltekkes Manado//TINUTUAN//ID'];
        $tambah = function ($id, $mulai, $akhir, $judul, $status = 'CONFIRMED') use (&$baris) {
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
            foreach (Agenda::all() as $a) {
                $tambah('ag-'.$a->id, ';VALUE=DATE:'.str_replace('-', '', $a->mulai), ';VALUE=DATE:'.CarbonImmutable::parse($a->selesai)->addDay()->format('Ymd'), $a->judul);
            }
        }
        $baris[] = 'END:VCALENDAR';

        return response(implode("\r\n", $baris)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8']);
    }

    public function semester(Request $r)
    {
        $tanggal = $this->tanggal($r);
        $awal = $tanggal->setDate($tanggal->year, $tanggal->month <= 6 ? 1 : 7, 1);
        $akhir = $awal->addMonths(6)->subDay();
        $agenda = Agenda::where('mulai', '<=', $akhir->toDateString())->where('selesai', '>=', $awal->toDateString())->orderBy('mulai')->get();

        return Pdf::loadView('aset.pdf', compact('agenda', 'awal', 'akhir'))->download('kalender-semester.pdf');
    }

    public function kelola(Request $r)
    {
        $agenda = Agenda::orderByDesc('mulai')->get();
        $a = $agenda->find($r->integer('id')) ?? new Agenda;

        return view('aset.agenda', compact('agenda', 'a'));
    }

    public function simpan(Request $r)
    {
        $r->validate(['excel' => 'nullable|file|mimes:xlsx|max:10240']);
        $aturan = [
            'judul' => 'required|string|max:200', 'jenis' => ['required', Rule::in(Agenda::JENIS)],
            'mulai' => 'required|date_format:Y-m-d', 'selesai' => 'required|date_format:Y-m-d|after_or_equal:mulai',
            'warna' => 'nullable|hex_color', 'prodi_kode' => 'nullable|string|max:30',
        ];
        if ($r->hasFile('excel')) {
            $rows = IOFactory::load($r->file('excel')->path())->getActiveSheet()->toArray(null, false, false);
            DB::transaction(function () use ($rows, $aturan) {
                foreach (array_slice($rows, 1) as $row) {
                    if (blank($row[0])) {
                        continue;
                    }
                    [$judul,$jenis,$mulai,$selesai,$blokir,$prodi] = array_pad($row, 6, null);
                    foreach (['mulai', 'selesai'] as $field) {
                        if (is_numeric($$field)) {
                            $$field = Date::excelToDateTimeObject($$field)->format('Y-m-d');
                        }
                    }
                    $d = validator(compact('judul', 'jenis', 'mulai', 'selesai') + ['prodi_kode' => $prodi ? (string) $prodi : null], $aturan)->validate();
                    Agenda::create($d + ['memblokir_layanan' => filter_var($blokir, FILTER_VALIDATE_BOOLEAN), 'sumber' => 'impor', 'dibuat_oleh' => auth()->id()]);
                }
            });
        } else {
            $a = $r->filled('id') ? Agenda::findOrFail($r->integer('id')) : new Agenda;
            abort_if(in_array($a->sumber, ['panada', 'info_spmb']), 403);
            if ($r->has('hapus')) {
                $a->delete();
                audit('kalender.hapus', ['id' => $a->id]);
            } else {
                $a->fill($r->validate($aturan));
                $a->memblokir_layanan = $r->boolean('memblokir_layanan');
                $a->dibuat_oleh ??= auth()->id();
                $a->save();
            }
        }

        return redirect('/panel/kalender')->with('success', 'Kalender diperbarui.');
    }
}
