<?php

namespace App\Domain\Kunjungan;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** Tamu yang menemui orang atau unit hanya dicatat. Nomor antrian khusus untuk layanan di loket. */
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
            'pegawai_tujuan_id' => ['nullable', ...($booking ? ['required_without_all:jenis_layanan_id,tujuan_lain'] : []), 'prohibits:jenis_layanan_id,tujuan_lain', 'integer', Rule::exists('pegawai', 'id')->where('aktif', 1)],
            'tujuan_lain' => ['nullable', 'string', 'max:150', 'prohibits:jenis_layanan_id'],
            'keperluan' => 'required|string|max:255',
            'jadwal_usulan' => $booking ? 'required|date_format:Y-m-d\TH:i' : 'prohibited',
            'jenis_layanan_id' => $vip ? 'prohibited' : 'nullable|integer|exists:jenis_layanan,id',
            'foto' => [
                'bail', $booking ? 'prohibited' : ($vip ? 'required' : 'nullable'),
                'image', 'mimes:jpg,jpeg,png,webp', 'max:10240',
                static function (string $attribute, UploadedFile $foto, Closure $fail): void {
                    $ukuran = $foto->dimensions();
                    if (! $ukuran || $ukuran[0] * $ukuran[1] > 24_000_000) {
                        $fail('Pilih foto yang dapat dibaca dengan resolusi maksimal 24 megapiksel.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai_tujuan_id.required_without_all' => 'Pilih urusan Anda terlebih dahulu.',
            'pegawai_tujuan_id.prohibits' => 'Pilih satu urusan saja, layanan di loket atau menemui orang.',
            'tujuan_lain.prohibits' => 'Pilih satu urusan saja, layanan di loket atau menemui orang.',
            'no_wa.regex' => 'Masukkan nomor WhatsApp Indonesia yang valid, misalnya 081234567890.',
        ];
    }
}
