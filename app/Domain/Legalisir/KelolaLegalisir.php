<?php

namespace App\Domain\Legalisir;

use App\Domain\Layanan\FormLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KelolaLegalisir
{
    public function index(Request $request)
    {
        $nim = $request->validate(['nim' => 'nullable|string|max:30'])['nim'] ?? null;
        $alumni = $nim ? lulusan($nim) : null;
        $daftar = Legalisir::join('mahasiswa_alumni as m', 'm.id', '=', 'legalisir.mahasiswa_alumni_id')
            ->select('legalisir.*', 'm.nama', 'm.nim', 'm.no_wa')->latest('legalisir.id')->paginate(30);

        return view('layanan.legalisir', compact('alumni', 'daftar', 'nim'));
    }

    public function baru(FormLayanan $request)
    {
        $data = $request->validated();
        lulusan($data['nim']);
        $record = DB::transaction(function () use ($data) {
            $m = DB::table('mahasiswa_alumni')->where('nim', $data['nim'])->lockForUpdate()->first();
            $ijazah = $data['nomor_ijazah'] ?? $m->nomor_ijazah;
            if ($m->status !== 'lulus' || ! $ijazah || (! empty($m->tahap_ijazah) && ! in_array($m->tahap_ijazah, ['terbit', 'siap_diambil', 'diambil']))) {
                throw ValidationException::withMessages(['nim' => 'Pastikan alumni sudah lulus dan ijazah telah terbit beserta nomornya.']);
            }
            $sumber = $ijazah === $m->nomor_ijazah ? ($m->sumber_nomor_ijazah ?? 'manual') : 'manual';
            if ($ijazah !== $m->nomor_ijazah) {
                DB::table('mahasiswa_alumni')->where('id', $m->id)->update(['nomor_ijazah' => $ijazah, 'sumber_nomor_ijazah' => 'manual', 'updated_at' => now()]);
            }

            return Legalisir::create([
                'nomor' => nomor('legalisir'), 'mahasiswa_alumni_id' => $m->id, 'jenis_dokumen' => $data['jenis_dokumen'],
                'jumlah_lembar' => $data['jumlah_lembar'], 'nomor_ijazah' => $ijazah, 'sumber_nomor_ijazah' => $sumber,
                'kunjungan_id' => empty($data['kunjungan']) ? null : DB::table('kunjungan')->where('kode', $data['kunjungan'])->value('id'),
            ]);
        });

        return redirect('/panel/legalisir')->with('success', 'Permohonan diterima dengan nomor '.$record->nomor);
    }

    public function tahap(FormLayanan $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $item = Legalisir::lockForUpdate()->findOrFail($id);
            abort_unless($item->status === $request->status, 409, 'Status permohonan berubah.');
            $berikut = StatusLegalisir::from($item->status)->berikutnya();
            $item->status = $berikut->value;
            if ($berikut === StatusLegalisir::Diambil) {
                $item->diambil_oleh = $request->diambil_oleh;
                $item->diambil_pada = now();
            }
            $item->save();
        });

        return back()->with('success', 'Status legalisir diperbarui.');
    }
}
