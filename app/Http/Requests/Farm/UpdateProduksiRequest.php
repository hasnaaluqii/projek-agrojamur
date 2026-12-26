<?php

namespace App\Http\Requests\Farm;

/**
 * Validasi Edit Produksi – Anggota 2.
 * Sama dengan form tambah, ditambah tanggal (boleh dikoreksi, tidak boleh di masa depan).
 * Pemakaian bahan dan stok dihitung ulang di controller (StokService, dalam transaksi).
 */
class UpdateProduksiRequest extends StoreProduksiRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'tanggal.required' => 'Tanggal produksi wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
            'tanggal.after_or_equal' => 'Tanggal produksi tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal produksi tidak boleh melewati hari ini.',
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['tanggal' => 'Tanggal'];
    }
}