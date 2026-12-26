<?php

namespace App\Http\Requests\Office;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePesananRequest extends FormRequest
{
    public const STATUS_BAYAR = ['Lunas', 'Belum'];

    public function authorize(): bool
    {
        return true; 
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('nama_pembeli')) {
            $data['nama_pembeli'] = preg_replace('/\s+/u', ' ', trim((string) $this->input('nama_pembeli')));
        }

        if ($this->has('jumlah_kg')) {
            $data['jumlah_kg'] = str_replace(',', '.', trim((string) $this->input('jumlah_kg')));
        }

        if ($this->has('harga_per_kg')) {
            $harga = trim(preg_replace('/^rp\.?/i', '', trim((string) $this->input('harga_per_kg'))));
            $harga = str_replace(' ', '', $harga);
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $harga)) {
                $harga = str_replace('.', '', $harga);
            }
            $data['harga_per_kg'] = $harga;
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'nama_pembeli' => ['required', 'string', 'min:2', 'max:100', "regex:/^[\\pL\\pN\\s.,'&()\\/-]+$/u"],
            'jumlah_kg'    => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:100000'],
            'harga_per_kg' => ['required', 'integer', 'min:100', 'max:5000000'],
            'metode_kirim' => ['required', Rule::in(config('agro.metode_kirim'))],
            'status_bayar' => ['required', Rule::in(self::STATUS_BAYAR)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_pembeli.required' => 'Nama pembeli wajib diisi.',
            'nama_pembeli.min'      => 'Nama pembeli minimal 2 huruf.',
            'nama_pembeli.max'      => 'Nama pembeli maksimal 100 karakter.',
            'nama_pembeli.regex'    => 'Nama pembeli hanya boleh berisi huruf, angka, spasi, dan tanda baca . , \' & ( ) / -',
            'jumlah_kg.required'    => 'Jumlah jamur wajib diisi.',
            'jumlah_kg.numeric'     => 'Jumlah jamur harus berupa angka.',
            'jumlah_kg.decimal'     => 'Jumlah jamur maksimal 2 angka di belakang koma.',
            'jumlah_kg.min'         => 'Jumlah jamur minimal 0,1 Kg.',
            'jumlah_kg.max'         => 'Jumlah jamur maksimal 100.000 Kg.',
            'harga_per_kg.required' => 'Harga per Kg wajib diisi.',
            'harga_per_kg.integer'  => 'Harga per Kg harus berupa angka rupiah tanpa koma.',
            'harga_per_kg.min'      => 'Harga per Kg minimal Rp 100.',
            'harga_per_kg.max'      => 'Harga per Kg maksimal Rp 5.000.000.',
            'metode_kirim.required' => 'Pilih metode kirim.',
            'metode_kirim.in'       => 'Metode kirim tidak valid.',
            'status_bayar.required' => 'Pilih status bayar.',
            'status_bayar.in'       => 'Status bayar harus Lunas atau Belum.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_pembeli' => 'nama pembeli',
            'jumlah_kg'    => 'jumlah jamur',
            'harga_per_kg' => 'harga per Kg',
            'metode_kirim' => 'metode kirim',
            'status_bayar' => 'status bayar',
        ];
    }
}