<?php

namespace App\Http\Requests;

use App\Domain\Kalender\Agenda;
use Illuminate\Foundation\Http\FormRequest;

class AgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('kelola kalender');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->hasFile('excel') || $this->input('aksi') === 'impor') {
            return ['excel' => 'required|file|mimes:xlsx|extensions:xlsx|max:10240', 'id' => 'prohibited', 'hapus' => 'prohibited'];
        }

        if ($this->has('hapus')) {
            return ['id' => 'required|integer', 'hapus' => 'accepted'];
        }

        return ['id' => 'nullable|integer'] + Agenda::aturan();
    }
}
