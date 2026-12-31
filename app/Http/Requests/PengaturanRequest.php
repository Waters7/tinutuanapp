<?php

namespace App\Http\Requests;

use App\Domain\Integrasi\Sambungan;
use App\Domain\Master\JamOperasional;
use App\Http\Controllers\MasterController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('kelola pengaturan');
    }

    /** BRUDEL dan Info SPMB menyalin token bersama baris alamatnya untuk berkas .env, jadi yang diambil hanya tokennya. */
    protected function prepareForValidation(): void
    {
        if ($this->route('jenis') === 'token' && is_string($this->input('token'))) {
            $this->merge(['token' => trim((string) preg_replace('/^.*_TOKEN\s*=/s', '', $this->input('token')), " \t\r\n\"'")]);
        }
    }

    public function rules(): array
    {
        return match ($this->route('jenis')) {
            'impor' => ['tabel' => ['required', Rule::in(array_keys(MasterController::IMPOR))], 'file' => 'required|file|mimes:xlsx|extensions:xlsx|max:10240'],
            'nomor' => [
                'jenis' => 'required|in:legalisir,surat_masuk,surat_keluar,berita_acara',
                'prefix' => ['required', 'string', 'max:24', 'regex:/^[A-Za-z0-9.-]+$/D'],
                'format' => ['required', 'string', 'max:110', 'regex:~^(?=.*\{no\})(?=.*\{tahun\})(?:\{(?:no|prefix|bulan_romawi|tahun|tanggal|bulanhari)\}|[A-Za-z0-9 /._-])+$~D'],
            ],
            'jam' => [
                'hari' => ['required', 'array:'.implode(',', array_keys(JamOperasional::HARI)), 'size:7'],
                'hari.*.aktif' => 'nullable|boolean',
                'hari.*.buka' => 'required|date_format:H:i', 'hari.*.tutup' => 'required|date_format:H:i',
                'hari.*.istirahat_mulai' => 'nullable|date_format:H:i', 'hari.*.istirahat_selesai' => 'nullable|date_format:H:i',
            ],
            'pos' => ['id' => 'nullable|integer|exists:pos_jaga,id', 'nama' => 'required|string|max:180', 'pin' => ['nullable', 'required_without:id', 'regex:/^[0-9]{4,6}$/D'], 'aktif' => 'nullable|boolean'],
            'perangkat' => ['id' => 'nullable|integer|exists:perangkat,id', 'nama' => 'required|string|max:180', 'aktif' => 'nullable|boolean', 'kode_baru' => 'nullable|boolean'],
            'integrasi', 'putus' => ['aplikasi' => ['required', Rule::in(array_keys(Sambungan::APLIKASI))]],
            'token' => ['aplikasi' => ['required', Rule::in(array_keys(Sambungan::APLIKASI))], 'token' => ['required', 'string', 'max:500', 'regex:~^[A-Za-z0-9._|/+=-]{20,}$~D']],
            default => abort(404),
        };
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->route('jenis') !== 'jam' || $validator->errors()->isNotEmpty()) {
                return;
            }
            foreach ($this->jam() as $hari => $jam) {
                $pesan = match (true) {
                    $jam['tutup'] <= $jam['buka'] => 'jam tutup harus setelah jam buka.',
                    (bool) $jam['istirahat_mulai'] !== (bool) $jam['istirahat_selesai'] => 'isi awal dan akhir istirahat, atau kosongkan keduanya.',
                    $jam['istirahat_mulai'] && ($jam['istirahat_mulai'] < $jam['buka'] || $jam['istirahat_selesai'] <= $jam['istirahat_mulai'] || $jam['istirahat_selesai'] > $jam['tutup']) => 'jam istirahat harus berurutan dan berada di antara jam buka dan tutup.',
                    default => null,
                };
                if ($pesan) {
                    $validator->errors()->add('hari.'.$hari, JamOperasional::HARI[$hari].': '.$pesan);
                }
            }
        }];
    }

    /** @return array<int, array{aktif: bool, buka: string, tutup: string, istirahat_mulai: ?string, istirahat_selesai: ?string}> */
    public function jam(): array
    {
        $semua = [];
        foreach (array_keys(JamOperasional::HARI) as $hari) {
            $semua[$hari] = [
                'aktif' => $this->boolean("hari.$hari.aktif"),
                'buka' => $this->input("hari.$hari.buka"), 'tutup' => $this->input("hari.$hari.tutup"),
                'istirahat_mulai' => $this->input("hari.$hari.istirahat_mulai"), 'istirahat_selesai' => $this->input("hari.$hari.istirahat_selesai"),
            ];
        }

        return $semua;
    }

    public function messages(): array
    {
        return [
            'format.regex' => 'Format harus berisi {no} dan {tahun}. Gunakan hanya penanda yang tersedia.',
            'prefix.regex' => 'Awalan hanya boleh berisi huruf, angka, titik dan tanda hubung.',
            'hari.*.*.required' => 'Lengkapi jam buka dan jam tutup setiap hari.',
            'hari.*.*.date_format' => 'Tulis jam dengan format 08:00.',
            'pin.regex' => 'PIN harus terdiri dari 4 hingga 6 angka.',
            'token.required' => 'Tempel tokennya dulu.',
            'token.regex' => 'Token ini tidak lengkap. Salin lagi dari aplikasi asalnya, lalu tempel seluruhnya.',
        ];
    }
}
