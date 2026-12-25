<?php

namespace App\Livewire;

use App\Domain\Master\JamOperasional;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AntrianLobi extends Component
{
    public function render()
    {
        $loket = DB::table('loket as l')->join('jenis_layanan as j', 'l.jenis_layanan_id', '=', 'j.id')
            ->where('l.aktif', true)->orderBy('l.id')->get(['l.id', 'l.nama', 'j.nama as layanan']);
        $aktif = DB::table('antrian')->where('tanggal', now('Asia/Makassar')->toDateString())
            ->whereIn('status', ['dipanggil', 'dilayani'])->whereNull('deleted_at')->pluck('kode_tampil', 'loket_id');

        $operasional = JamOperasional::keadaan(app()->getLocale());

        return view('livewire.antrian-lobi', compact('loket', 'aktif', 'operasional'));
    }
}
