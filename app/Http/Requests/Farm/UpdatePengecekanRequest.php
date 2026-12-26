<?php

namespace App\Http\Requests\Farm;

class UpdatePengecekanRequest extends StorePengecekanRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        foreach (['waktu_cek', 'waktu_siram'] as $kunci) {
            if (is_string($this->input($kunci))) {
                $this->merge([$kunci => str_replace('T', ' ', $this->input($kunci))]);
            }
        }
    }

    public function rules(): array
    {
        return parent::rules() + [
            'waktu_cek'     => ['required', 'date', 'before_or_equal:now'],
            'sudah_disiram' => ['required', 'in:0,1'],
            'waktu_siram'   => ['nullable', 'date', 'after_or_equal:waktu_cek', 'before_or_equal:now'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'waktu_cek.required'          => 'Waktu cek wajib diisi.',
            'waktu_cek.date'              => 'Format waktu cek tidak valid.',
            'waktu_cek.before_or_equal'   => 'Waktu cek tidak boleh melebihi waktu sekarang.',
            'sudah_disiram.required'      => 'Pilih status siram.',
            'sudah_disiram.in'            => 'Status siram tidak valid.',
            'waktu_siram.date'            => 'Format waktu siram tidak valid.',
            'waktu_siram.after_or_equal'  => 'Waktu siram tidak boleh sebelum waktu cek.',
            'waktu_siram.before_or_equal' => 'Waktu siram tidak boleh melebihi waktu sekarang.',
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'waktu_cek'     => 'Waktu cek',
            'sudah_disiram' => 'Status siram',
            'waktu_siram'   => 'Waktu siram',
        ];
    }
}