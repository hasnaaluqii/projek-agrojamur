<?php

namespace App\Http\Requests\Office;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pengaturan bahan oleh Owner – Anggota 5.
 * Hanya batas_minimum dan takaran_per_baglog yang dapat diubah; nama, satuan, dan stok
 * tidak ikut diterima (stok hanya berubah lewat bahan masuk dan produksi).
 */
class UpdateBahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role:owner
    }

    protected function prepareForValidation(): void
    {
        $data = [];
        foreach (['batas_minimum', 'takaran_per_baglog'] as $k) {
            if ($this->has($k)) {
                $data[$k] = str_replace(',', '.', trim((string) $this->input($k)));
            }
        }
        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'batas_minimum'      => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'takaran_per_baglog' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'batas_minimum.required'      => 'Batas minimum wajib diisi.',
            'batas_minimum.numeric'       => 'Batas minimum harus berupa angka.',
            'batas_minimum.decimal'       => 'Batas minimum maksimal 2 angka di belakang koma.',
            'batas_minimum.min'           => 'Batas minimum tidak boleh negatif.',
            'batas_minimum.max'           => 'Batas minimum maksimal 999.999,99.',
            'takaran_per_baglog.required' => 'Takaran per baglog wajib diisi.',
            'takaran_per_baglog.numeric'  => 'Takaran per baglog harus berupa angka.',
            'takaran_per_baglog.decimal'  => 'Takaran per baglog maksimal 2 angka di belakang koma.',
            'takaran_per_baglog.min'      => 'Takaran per baglog tidak boleh negatif.',
            'takaran_per_baglog.max'      => 'Takaran per baglog maksimal 1.000.',
        ];
    }
}