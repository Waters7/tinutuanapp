<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GantiSandiRequest extends FormRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'sandi_lama' => 'bail|required|string|max:128|current_password',
            'sandi_baru' => 'bail|required|string|min:10|max:128|different:sandi_lama|confirmed',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sandi_lama.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'sandi_baru.different' => 'Gunakan kata sandi baru yang berbeda dari kata sandi saat ini.',
            'sandi_baru.confirmed' => 'Pengulangan kata sandi baru tidak sama.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['sandi_lama' => 'Kata sandi saat ini', 'sandi_baru' => 'Kata sandi baru'];
    }
}
