<?php

namespace App\Http\Requests\Office;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi Catat Uang Keluar – Anggota 5.
 * jenis_arus TIDAK diterima dari browser: form ini selalu mencatat Keluar.
 * Kategori wajib dipilih dari config('agro.kategori_pengeluaran'), nominal wajib > 0.
 */
class StoreTransaksiKasRequest extends FormRequest
{
    public const KATEGORI_LAINNYA = 'Lainnya';

    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role:office,owner
    }

    protected function prepareForValidation(): void
    {
        $data = [];
        if ($this->has('nominal')) {
            $data['nominal'] = StoreBahanMasukRequest::bersihkanRupiah($this->input('nominal'));
        }
        if ($this->has('keterangan')) {
            $ket = preg_replace('/\s+/u', ' ', trim((string) $this->input('keterangan')));
            $data['keterangan'] = $ket === '' ? null : $ket;
        }
        $this->merge($data);
    }

    /** Kategori yang boleh dipilih (Uang Keluar). */
    protected function pilihanKategori(): array
    {
        return array_keys(config('agro.kategori_pengeluaran'));
    }

    public function rules(): array
    {
        return [
            'kategori' => ['required', Rule::in($this->pilihanKategori())],
            'nominal' => ['required', 'integer', 'min:1', 'max:1000000000'],
            // Kategori "Lainnya" tidak menjelaskan dirinya sendiri → keterangan wajib
            'keterangan' => ['nullable', 'required_if:kategori,'.self::KATEGORI_LAINNYA, 'string', 'max:255'],
            'waktu_transaksi' => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori.required' => 'Pilih kategori pengeluaran.',
            'kategori.in' => 'Kategori tidak valid.',
            'nominal.required' => 'Jumlah pengeluaran wajib diisi.',
            'nominal.integer' => 'Jumlah pengeluaran harus berupa angka rupiah tanpa koma.',
            'nominal.min' => 'Jumlah pengeluaran harus lebih dari 0.',
            'nominal.max' => 'Jumlah pengeluaran maksimal Rp 1.000.000.000.',
            'keterangan.required_if' => 'Keterangan wajib diisi jika kategori Lainnya dipilih.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
            'waktu_transaksi.required' => 'Waktu pengeluaran wajib diisi.',
            'waktu_transaksi.date_format' => 'Format waktu pengeluaran tidak valid.',
            'waktu_transaksi.before_or_equal' => 'Waktu pengeluaran tidak boleh melewati waktu sekarang.',
        ];
    }
}