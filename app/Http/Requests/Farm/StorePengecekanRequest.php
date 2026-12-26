<?php

namespace App\Http\Requests\Farm;

use Illuminate\Foundation\Http\FormRequest;

class StorePengecekanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'suhu_celsius'      => $this->angka('suhu_celsius'),
            'kelembapan_persen' => $this->angka('kelembapan_persen'),
        ]);
    }

    public function rules(): array
    {
        return [
            'id_kumbung'        => ['required', 'integer', 'exists:kumbung,id'],
            'suhu_celsius'      => ['required', 'numeric', 'decimal:0,1', 'min:0', 'max:60'],
            'kelembapan_persen' => ['required', 'numeric', 'decimal:0,1', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kumbung.required'        => 'Pilih lokasi kumbung terlebih dahulu.',
            'id_kumbung.exists'          => 'Kumbung yang dipilih tidak terdaftar.',
            'suhu_celsius.required'      => 'Suhu kumbung wajib diisi.',
            'suhu_celsius.numeric'       => 'Suhu harus berupa angka.',
            'suhu_celsius.decimal'       => 'Suhu maksimal 1 angka di belakang koma.',
            'suhu_celsius.min'           => 'Suhu tidak boleh bernilai negatif.',
            'suhu_celsius.max'           => 'Suhu maksimal 60 °C. Periksa kembali alat ukur.',
            'kelembapan_persen.required' => 'Kelembapan kumbung wajib diisi.',
            'kelembapan_persen.numeric'  => 'Kelembapan harus berupa angka.',
            'kelembapan_persen.decimal'  => 'Kelembapan maksimal 1 angka di belakang koma.',
            'kelembapan_persen.min'      => 'Kelembapan tidak boleh bernilai negatif.',
            'kelembapan_persen.max'      => 'Kelembapan maksimal 100%.',
        ];
    }

    public function attributes(): array
    {
        return [
            'id_kumbung'        => 'Kumbung',
            'suhu_celsius'      => 'Suhu',
            'kelembapan_persen' => 'Kelembapan',
        ];
    }

    protected function angka(string $kunci): mixed
    {
        $nilai = $this->input($kunci);

        return is_string($nilai) ? str_replace(',', '.', trim($nilai)) : $nilai;
    }
}