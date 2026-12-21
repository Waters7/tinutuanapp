<?php

namespace App\Domain\Kunjungan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormKunjungan extends FormRequest
{
    public const KATEGORI = [
        'mahasiswa' => 'Mahasiswa', 'alumni' => 'Alumni', 'camaba' => 'Camaba',
        'mitra' => 'Mitra Kerja', 'wali' => 'Orang Tua/Wali', 'tamu' => 'Tamu',
    ];

    public function rules(): array
    {
        $booking = $this->is('booking');
        $vip = $this->is('panel/kunjungan/vip');

        return [
            'kategori' => ['required', Rule::in(array_keys(self::KATEGORI))],
            'nama' => 'required|string|max:150',
            'nim' => 'nullable|required_if:kategori,mahasiswa,alumni|string|max:30',
            'kode_pendaftar' => 'nullable|string|max:50',
            'instansi' => 'nullable|string|max:200',
            'no_wa' => [$booking ? 'required' : 'nullable', 'string', 'regex:/^(\+?62|0)8[0-9]{8,11}$/'],
            'pegawai_tujuan_id' => [$booking ? 'required' : 'nullable', 'integer', Rule::exists('pegawai', 'id')->where('aktif', 1)],
            'keperluan' => 'required|string|max:255',
            'jadwal_usulan' => $booking ? 'required|date_format:Y-m-d\TH:i' : 'prohibited',
            'jenis_layanan_id' => $booking || $vip ? 'prohibited' : 'nullable|integer|exists:jenis_layanan,id',
            'foto' => [$booking ? 'prohibited' : ($vip ? 'required' : 'nullable'), 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return ['no_wa.regex' => 'Masukkan nomor WhatsApp Indonesia yang valid, misalnya 081234567890.'];
    }
}
