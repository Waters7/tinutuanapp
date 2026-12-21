<?php

namespace App\Domain\Aset;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermohonanRequest extends FormRequest
{
    public function rules(): array
    {
        $sewa = $this->is('sewa');
        $batas = CarbonImmutable::today(KelolaPinjaman::ZONA)->addYear()->toDateString();

        return [
            'aset_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before:'.$batas],
            'sesi' => ['required', Rule::in(array_keys(KelolaPinjaman::SESI))],
            'pemohon' => [$sewa ? 'required' : 'nullable', 'string', 'max:150'],
            'instansi' => ['required', 'string', 'max:150'],
            'no_wa' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
            'keperluan' => ['required', 'string', 'max:250'],
            'jumlah_peserta' => ['required', 'integer', 'between:1,99999'],
            'surat' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_wa.regex' => 'Masukkan nomor WhatsApp Indonesia, misalnya 081234567890.',
            'surat.required' => 'Unggah surat permohonan.',
            'surat.mimes' => 'Gunakan PDF, JPG, PNG, atau WEBP.',
            'surat.max' => 'Ukuran surat maksimal 10 MB.',
            'tanggal.before' => 'Pilih tanggal dalam 12 bulan mendatang.',
        ];
    }
}
