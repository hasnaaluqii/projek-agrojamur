<?php

namespace App\Http\Requests\Profil;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_lengkap' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama_lengkap'))),
            'username'     => mb_strtolower(trim((string) $this->input('username'))),

            'no_whatsapp'  => preg_replace('/[\s\-.()+]/', '', (string) $this->input('no_whatsapp')),
        ]);
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'username'     => [
                'required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.]+$/',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'no_whatsapp'  => [
                'required', 'string', 'regex:/^(08\d{8,13}|628\d{7,12})$/',
                Rule::unique('users', 'no_whatsapp')->ignore($id),
            ],

            'sandi_lama'   => ['nullable', 'required_with:sandi_baru', 'current_password'],
            'sandi_baru'   => ['nullable', 'required_with:sandi_lama', 'confirmed', 'different:sandi_lama', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required'    => 'Nama lengkap wajib diisi.',
            'nama_lengkap.min'         => 'Nama lengkap minimal 3 huruf.',
            'nama_lengkap.regex'       => 'Nama lengkap hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
            'username.required'        => 'Username akun wajib diisi.',
            'username.min'             => 'Username minimal 3 karakter.',
            'username.regex'           => 'Username hanya boleh huruf kecil, angka, titik, dan garis bawah (contoh: asep_farm).',
            'username.unique'          => 'Username sudah dipakai pengguna lain.',
            'no_whatsapp.required'     => 'Nomor WhatsApp wajib diisi.',
            'no_whatsapp.regex'        => 'Nomor WhatsApp harus diawali 08 atau 628 dan berisi 10–15 digit.',
            'no_whatsapp.unique'       => 'Nomor WhatsApp sudah dipakai pengguna lain.',
            'sandi_lama.required_with' => 'Isi sandi lama untuk mengganti kata sandi.',
            'sandi_lama.current_password' => 'Sandi lama tidak cocok.',
            'sandi_baru.required_with' => 'Isi sandi baru jika ingin mengganti kata sandi.',
            'sandi_baru.confirmed'     => 'Ulangi sandi baru tidak cocok.',
            'sandi_baru.different'     => 'Sandi baru harus berbeda dari sandi lama.',
            'sandi_baru.min'           => 'Sandi baru minimal 8 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'Nama lengkap',
            'username'     => 'Username akun',
            'no_whatsapp'  => 'Nomor WhatsApp',
            'sandi_lama'   => 'Sandi lama',
            'sandi_baru'   => 'Sandi baru',
        ];
    }
}