<?php

namespace App\Domain\Layanan;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Keamanan\AksesCctv;
use App\Domain\Keamanan\JadwalJaga;
use App\Domain\Keamanan\Laporan;
use App\Domain\Keamanan\PetugasJaga;
use App\Domain\Paket\Paket;
use App\Domain\Tiket\Tiket;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormLayanan extends FormRequest
{
    public function rules(): array
    {
        $foto = 'required|image|mimes:jpg,jpeg,png,webp|max:10240';
        $pdf = 'nullable|file|mimes:pdf|max:10240';
        $teks = 'required|string|max:255';
        $panjang = 'required|string|max:6000';
        $hp = ['nullable', 'string', 'max:20', function (string $kolom, mixed $nilai, Closure $gagal): void {
            if (! app(TautanWhatsapp::class)->normalisasi((string) $nilai)) {
                $gagal('Nomor HP tidak valid. Contoh, 081234567890.');
            }
        }];
        $tamu = ['exclude_unless:kategori,jaga_malam', 'exclude_unless:ada_tamu,1'];
        $surat = ['perihal' => $teks, 'tanggal_surat' => 'required|date_format:Y-m-d', 'file' => $pdf];

        return match ($this->route()->getName()) {
            'legalisir.baru' => [
                'nim' => 'required|string|max:30',
                'manual' => 'nullable|boolean', 'nama' => [Rule::requiredIf($this->boolean('manual')), 'nullable', 'string', 'max:255'],
                'prodi_kode' => 'nullable|string|exists:prodi,kode',
                'no_wa' => ['nullable', 'string', 'regex:/^(?:0|\+?62)8[0-9]{8,11}$/D'],
                'jenis_dokumen' => 'required|in:ijazah,transkrip,lainnya', 'jumlah_lembar' => 'required|integer|min:1|max:1000',
                'nomor_ijazah' => [Rule::requiredIf($this->boolean('manual')), 'nullable', 'string', 'max:255'], 'terbit' => 'accepted',
                'nomor_awal' => 'nullable|string|max:255',
                'kunjungan' => 'nullable|string|max:255',
            ],
            'legalisir.koreksi' => ['jenis_dokumen' => 'required|in:ijazah,transkrip,lainnya', 'jumlah_lembar' => 'required|integer|min:1|max:1000'],
            'legalisir.batal', 'lapor.berita' => [],
            'legalisir.tahap' => ['status' => 'required|in:diterima,diproses,ditandatangani,siap_diambil', 'diambil_oleh' => 'required_if:status,siap_diambil|nullable|string|max:255'],
            'paket.baru', 'paket.publik.baru' => ['foto' => $foto, 'nama' => $teks,
                'no_hp' => [Rule::requiredIf($this->routeIs('paket.publik.baru')), ...$hp],
                'lokasi' => ['required', Rule::in(Paket::LOKASI)], 'diterima_sebagai' => ['required', Rule::in(array_keys(Paket::PENERIMA))],
                'diterima_oleh' => 'required|string|max:100'],
            'paket.serah' => ['foto_serah' => $foto, 'diambil_oleh' => $teks],
            'paket.koreksi' => ['nama' => $teks, 'no_hp' => $hp, 'lokasi' => ['nullable', Rule::in(Paket::LOKASI)]],
            'surat.keluar.ubah' => $surat + ['tujuan' => $teks, 'penandatangan' => $teks],
            'surat.masuk', 'surat.masuk.ubah' => $surat + ['nomor_surat' => $teks, 'asal' => $teks, 'kepada' => $teks, 'pengantar' => 'nullable|string|max:255', 'tanggal_terima' => 'required|date_format:Y-m-d|after_or_equal:tanggal_surat'],
            'surat.keluar' => $surat + ['kode_klasifikasi' => 'required|regex:/^[A-Za-z0-9.-]{1,40}$/', 'tujuan' => $teks, 'penandatangan' => $teks],
            'surat.disposisi' => ['ke_unit_id' => 'required|integer|exists:unit_kerja,id', 'catatan' => $panjang],
            'surat.arsip' => ['diserahkan' => 'required|boolean'],
            'surat.tahap' => ['status' => 'required|in:baru,diproses'],
            'lapor.pin' => ['pos_jaga_id' => 'required|integer', 'pin' => 'required|digits_between:4,6'],
            'lapor.baru' => [
                'nama_petugas' => [Rule::requiredIf(! $this->user()?->petugasKeamanan()), 'nullable', 'string', 'max:100'],
                'kategori' => ['required', Rule::in(array_keys(Laporan::KATEGORI))], 'tingkat' => 'required|in:ringan,sedang,berat',
                'ada_tamu' => ['exclude_unless:kategori,jaga_malam', 'required', 'boolean'],
                'tamu' => [...$tamu, 'required', 'array', 'min:1', 'max:10'], 'tamu.*' => [...$tamu, 'array:nama,asal,identitas'],
                'tamu.*.nama' => [...$tamu, 'required', 'string', 'max:150'], 'tamu.*.asal' => [...$tamu, 'required', 'string', 'max:150'],
                'tamu.*.identitas' => [...$tamu, 'required', 'boolean'],
                'foto' => [Rule::requiredIf($this->input('kategori') !== 'jaga_malam'), 'array', 'min:1', 'max:5'], 'foto.*' => $foto, 'lokasi' => $teks,
                'lat' => 'nullable|required_with:lng|numeric|between:-90,90', 'lng' => 'nullable|required_with:lat|numeric|between:-180,180',
                'kronologi' => $panjang, 'pihak_terlibat' => 'nullable|string|max:1000', 'waktu_kejadian' => 'required|date_format:Y-m-d\TH:i|before_or_equal:'.now('Asia/Makassar')->format('Y-m-d\TH:i'),
            ],
            'lapor.tindak' => ['catatan' => $panjang, 'status' => 'required|in:baru,ditindaklanjuti', 'catat' => 'nullable|boolean'],
            'lapor.draf' => ['isi' => 'required|string|max:15000'],
            'jaga.simpan' => [
                'pos' => 'required|integer', 'bulan' => 'required|date_format:Y-m', 'versi' => 'required|string|size:64',
                'baris' => 'nullable|array|max:'.JadwalJaga::BATAS, 'baris.*' => 'array:nama,pola',
                'baris.*.nama' => 'required|string|max:100|distinct:ignore_case', 'baris.*.pola' => 'required|string|regex:/^[PSML-]{28,31}$/D',
            ],
            'jaga.impor' => ['pos' => 'required|integer', 'bulan' => 'required|date_format:Y-m', 'file' => 'required|file|extensions:xlsx|mimes:xlsx|max:2048'],
            'jaga.shift' => [
                'shift' => 'required|array:P,S,M', 'shift.P' => 'required|array', 'shift.S' => 'required|array', 'shift.M' => 'required|array',
                'shift.*.aktif' => 'nullable|boolean', 'shift.*.mulai' => 'required|date_format:H:i', 'shift.*.selesai' => 'required|date_format:H:i|different:shift.*.mulai',
            ],
            'jaga.petugas.simpan' => [
                'id' => 'nullable|integer|exists:petugas_jaga,id',
                'no_wa' => [...$hp, function (string $kolom, mixed $nilai, Closure $gagal): void {
                    if ($lain = PetugasJaga::pemilik((string) $nilai)->firstWhere('id', '!=', $this->integer('id'))) {
                        $gagal('Nomor HP ini sudah dipakai '.$lain->nama.'. Nomor dipakai untuk masuk, jadi tiap petugas memerlukan nomor sendiri.');
                    }
                }], 'pos_jaga_id' => 'required|integer|exists:pos_jaga,id', 'aktif' => 'nullable|boolean',
                'nama' => ['required', 'string', 'max:100', Rule::unique('petugas_jaga')->where('pos_jaga_id', $this->integer('pos_jaga_id'))->ignore($this->integer('id'))],
            ],
            'jaga.qr.ganti' => ['pos' => 'required|integer|exists:pos_jaga,id'],
            'cctv.kirim' => [
                'nama' => $teks, 'instansi' => $teks, 'no_wa' => ['required', ...$hp], 'lokasi' => ['required', Rule::in(Paket::LOKASI)], 'titik' => $teks,
                'bentuk' => ['required', Rule::in(array_keys(AksesCctv::BENTUK))], 'mulai' => 'required|date_format:Y-m-d\TH:i',
                'selesai' => ['bail', 'required', 'date_format:Y-m-d\TH:i', 'after:mulai', ...$this->input('bentuk') === 'langsung' ? [] : ['before_or_equal:'.now('Asia/Makassar')->format('Y-m-d\TH:i')]],
                'keperluan' => 'required|string|min:10|max:2000', 'surat' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240', 'setuju' => 'accepted',
            ],
            'cctv.putuskan' => ['status' => 'required|in:disetujui,ditolak', 'catatan' => 'required_if:status,ditolak|nullable|string|max:1000'],
            'cctv.serah' => ['catatan' => 'nullable|string|max:1000'],
            'tiket.baru', 'bantuan.baru' => [
                ...$this->routeIs('bantuan.baru') ? ['nama_pemohon' => 'required|string|max:150', 'unit_pemohon' => 'required|string|max:200', 'no_wa' => ['required', ...$hp]] : [],
                'jenis' => ['required', Rule::in(array_keys(Tiket::JENIS))], 'rincian' => $panjang, 'tenggat' => 'required|in:hari_ini,besok,minggu_ini',
                'mendesak' => 'nullable|boolean', 'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,xlsx|max:10240',
                'progres_total' => 'nullable|integer|min:1|max:1000000',
            ],
            'tiket.ambil', 'tiket.batal', 'tiket.hapus' => [],
            'tiket.alih' => ['petugas_id' => 'nullable|integer'],
            'tiket.progres' => [
                'versi' => 'sometimes|required|string|size:64',
                'progres_selesai' => 'nullable|integer|min:0|max:1000000', 'progres_total' => 'nullable|integer|min:1|max:1000000',
                'kontak' => 'nullable|array|max:100', 'kontak.*' => 'required|array:status,catatan', 'kontak.*.status' => 'required|in:belum,terhubung,tidak_aktif', 'kontak.*.catatan' => 'nullable|string|max:255',
                'hasil' => $pdf, 'catatan_hasil' => 'nullable|string|max:6000', 'selesai' => 'nullable|boolean',
            ],
        };
    }
}
