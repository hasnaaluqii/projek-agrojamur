<?php

namespace App\Http\Requests\Profil;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFotoProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'foto_profil' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto_profil.required' => 'Pilih foto terlebih dahulu.',
            'foto_profil.image'    => 'Berkas harus berupa gambar.',
            'foto_profil.mimes'    => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto_profil.max'      => 'Ukuran foto maksimal 2 MB.',
            'foto_profil.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return ['foto_profil' => 'Foto profil'];
    }
}