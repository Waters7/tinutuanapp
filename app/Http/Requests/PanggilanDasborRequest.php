<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PanggilanDasborRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('kelola loket');
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'loket' => 'required|integer|min:1',
            'berikut' => 'required|integer|min:1',
        ];
    }
}
