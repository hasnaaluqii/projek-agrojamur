<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class LaporanRequest extends FormRequest
{
    public const TAHUN_AWAL = 2020;

    protected $redirectRoute = 'owner.laporan.index';
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role:owner
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'bulan' => $this->filled('bulan') ? trim((string) $this->input('bulan')) : (string) now()->month,
            'tahun' => $this->filled('tahun') ? trim((string) $this->input('tahun')) : (string) now()->year,
        ]);
    }

    public function rules(): array
    {
        return [
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:'.self::TAHUN_AWAL.','.now()->year],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $periode = (int) $this->input('tahun') * 100 + (int) $this->input('bulan');
                if ($periode > now()->year * 100 + now()->month) {
                    $validator->errors()->add('bulan', 'Periode laporan tidak boleh melewati bulan ini.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'bulan.required' => 'Pilih bulan laporan.',
            'bulan.integer' => 'Bulan laporan tidak valid.',
            'bulan.between' => 'Bulan laporan harus antara 1 dan 12.',
            'tahun.required' => 'Pilih tahun laporan.',
            'tahun.integer' => 'Tahun laporan tidak valid.',
            'tahun.between' => 'Tahun laporan harus antara '.self::TAHUN_AWAL.' dan '.now()->year.'.',
        ];
    }

    public function bulan(): int
    {
        return (int) $this->validated('bulan');
    }

    public function tahun(): int
    {
        return (int) $this->validated('tahun');
    }
}