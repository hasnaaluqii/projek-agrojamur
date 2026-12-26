<?php

namespace App\Http\Requests\Office;

/**
 * Validasi ubah transaksi kas – Anggota 5.
 * Field: kategori, nominal, keterangan, waktu. Jenis arus tidak dapat diubah.
 * Pilihan kategori mengikuti jenis arus transaksi yang diedit (Keluar → kategori pengeluaran,
 * Masuk manual → kategori pemasukan). Transaksi otomatis ditolak di controller.
 */
class UpdateTransaksiKasRequest extends StoreTransaksiKasRequest
{
    protected function pilihanKategori(): array
    {
        $kas = $this->route('kas');

        return $kas && $kas->jenis_arus === 'Masuk'
            ? array_keys(config('agro.kategori_pemasukan'))
            : array_keys(config('agro.kategori_pengeluaran'));
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'kategori.required' => 'Pilih kategori transaksi.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.min' => 'Nominal harus lebih dari 0.',
            'waktu_transaksi.required' => 'Waktu transaksi wajib diisi.',
            'waktu_transaksi.before_or_equal' => 'Waktu transaksi tidak boleh melewati waktu sekarang.',
        ]);
    }
}