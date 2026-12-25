<?php

namespace App\Domain\Aset;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProsesRequest extends FormRequest
{
    public function rules(): array
    {
        $batas = CarbonImmutable::today(KelolaPinjaman::ZONA)->addYear()->toDateString();

        return [
            'aksi' => ['required', 'in:verifikasi,setujui,tolak,tawarkan,tolak_bukti,bayar,batalkan,pakai,kembali'],
            'alasan' => ['required_if:aksi,tawarkan', 'nullable', 'string', 'max:500'],
            'tanggal' => ['exclude_unless:aksi,tawarkan', 'required', 'date_format:Y-m-d', 'before:'.$batas],
            'sesi' => ['exclude_unless:aksi,tawarkan', 'required', Rule::in(array_keys(KelolaPinjaman::SESI))],
            'harga' => ['nullable', 'integer', 'min:1', 'max:99999999999'],
            'satuan' => ['nullable', 'in:jam,hari'],
            'dasar_penetapan' => ['nullable', 'string', 'max:250'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'kondisi' => ['required_if:aksi,kembali', 'in:baik,rusak,hilang'],
            'km_akhir' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'foto' => ['required_if:aksi,kembali', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
