<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiwayatRequest extends FormRequest
{
    public const KANAL = ['wa' => 'WhatsApp', 'email' => 'Email'];

    public const STATUS = [
        'dibuka' => 'Tautan dibuka', 'menunggu' => 'Menunggu', 'simulasi' => 'Simulasi',
        'terkirim' => 'Terkirim', 'batal' => 'Batal', 'gagal' => 'Gagal',
    ];

    public function authorize(): bool
    {
        return $this->user()->hasRole('super_admin');
    }

    /** @return array<string, string|array> */
    public function rules(): array
    {
        return [
            'tab' => 'nullable|in:aktivitas,notifikasi',
            'cari' => 'nullable|string|max:80',
            'mulai' => 'nullable|date_format:Y-m-d',
            'sampai' => 'nullable|date_format:Y-m-d'.($this->filled('mulai') ? '|after_or_equal:mulai' : ''),
            'kanal' => ['nullable', Rule::in(array_keys(self::KANAL))],
            'status' => ['nullable', Rule::in(array_keys(self::STATUS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sampai.after_or_equal' => 'Tanggal akhir harus sama atau sesudah tanggal awal.',
        ];
    }
}
