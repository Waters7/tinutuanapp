<?php

namespace App\Domain\Aset;

use Illuminate\Foundation\Http\FormRequest;

class JawabanJadwalRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tawaran_id' => ['required', 'uuid'],
            'jawaban' => ['required', 'in:terima,tolak'],
        ];
    }
}
