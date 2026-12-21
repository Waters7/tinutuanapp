<?php

namespace App\Domain\Aset;

use Illuminate\Foundation\Http\FormRequest;

class ProsesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'aksi' => ['required', 'in:verifikasi,setujui,tolak,tawarkan,tolak_bukti,bayar,pakai,kembali'],
            'alasan' => ['nullable', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'kondisi' => ['required_if:aksi,kembali', 'in:baik,rusak,hilang'],
            'km_akhir' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'foto' => ['required_if:aksi,kembali', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
