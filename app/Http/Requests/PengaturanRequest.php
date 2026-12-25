<?php

namespace App\Http\Requests;

use App\Http\Controllers\MasterController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('kelola pengaturan');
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
            'pos' => ['id' => 'nullable|integer|exists:pos_jaga,id', 'nama' => 'required|string|max:180', 'pin' => ['nullable', 'required_without:id', 'regex:/^[0-9]{4,6}$/D'], 'aktif' => 'nullable|boolean'],
            'perangkat' => ['id' => 'nullable|integer|exists:perangkat,id', 'nama' => 'required|string|max:180', 'aktif' => 'nullable|boolean', 'kode_baru' => 'nullable|boolean'],
            default => abort(404),
        };
    }

    public function messages(): array
    {
        return [
            'format.regex' => 'Format harus berisi {no} dan {tahun}. Gunakan hanya penanda yang tersedia.',
            'prefix.regex' => 'Awalan hanya boleh berisi huruf, angka, titik dan tanda hubung.',
            'pin.regex' => 'PIN harus terdiri dari 4 hingga 6 angka.',
        ];
    }
}
