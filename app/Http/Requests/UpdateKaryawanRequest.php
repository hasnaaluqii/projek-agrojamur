<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->divisi === 'owner';
    }

    public function rules(): array
    {
        $id = $this->route('karyawan')?->id;

        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'no_whatsapp' => [
                'required',
                'string',
                'regex:/^08[0-9]{8,13}$/',
            ],
            'divisi' => ['required', Rule::in(['farm', 'office'])],
            'jabatan' => ['required', 'string', 'max:100'],
        ];
    }
}