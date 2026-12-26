<?php

namespace App\Http\Requests\Farm;

use Illuminate\Foundation\Http\FormRequest;

class JedaKukusanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['alasan' => trim((string) $this->input('alasan'))]);
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan jeda wajib diisi (contoh: gas habis, api kompor mati).',
            'alasan.min'      => 'Alasan jeda minimal 3 karakter.',
            'alasan.max'      => 'Alasan jeda maksimal 200 karakter.',
        ];
    }

    public function attributes(): array
    {
        return ['alasan' => 'Alasan jeda'];
    }
}