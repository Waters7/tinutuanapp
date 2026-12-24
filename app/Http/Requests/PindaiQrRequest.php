<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PindaiQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->input('tujuan') !== 'aset' || $this->user()?->can('kelola peminjaman');
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'tujuan' => 'required|string|in:booking,kunjungan,aset',
            'gambar' => 'bail|required|file|image|mimes:png,jpg,jpeg,webp|max:4096|dimensions:max_width=1024,max_height=1024',
        ];
    }
}
