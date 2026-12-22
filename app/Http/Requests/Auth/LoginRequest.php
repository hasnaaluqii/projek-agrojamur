<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => [
                'required',
                Rule::in(['owner', 'farm', 'office'])
            ],

            'username' => [
                'required',
                'string',
                'max:50'
            ],

            'password' => [
                'required',
                'string',
                'max:255'
            ],

            'remember' => [
                'nullable',
                'boolean'
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' =>
                'Pilih peran terlebih dahulu.',

            'role.in' =>
                'Peran yang dipilih tidak valid.',

            'username.required' =>
                'Nama pengguna wajib diisi.',

            'password.required' =>
                'Kata sandi wajib diisi.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => trim(
                (string) $this->input('username')
            ),

            'remember' => $this->boolean('remember'),
        ]);
    }
}