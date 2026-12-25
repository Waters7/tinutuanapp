<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PanggilanDasborRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user->can('kelola loket')
            && ($user->hasRole('super_admin') || ($user->loket_id && (int) $user->loket_id === $this->integer('loket')));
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
