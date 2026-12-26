<?php

namespace App\Http\Requests\Office;

class UpdatePesananRequest extends StorePesananRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'tanggal_pesan' => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'tanggal_pesan.required'        => 'Tanggal dan jam pesan wajib diisi.',
            'tanggal_pesan.date_format'     => 'Format tanggal pesan tidak valid.',
            'tanggal_pesan.before_or_equal' => 'Tanggal pesan tidak boleh melewati waktu sekarang.',
        ]);
    }
}