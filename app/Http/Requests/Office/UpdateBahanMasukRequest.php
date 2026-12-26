<?php

namespace App\Http\Requests\Office;

/**
 * Validasi ubah bahan masuk – Anggota 5.
 * Field sama dengan form tambah + tanggal & jam masuk. Koreksi stok (termasuk penolakan
 * stok minus dan batas kapasitas) dilakukan StokService::ubahBahanMasuk() di dalam transaksi.
 * catat_pengeluaran = 0 menghapus kas pengeluaran yang terhubung.
 */
class UpdateBahanMasukRequest extends StoreBahanMasukRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'tanggal_masuk'   => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
            // Centang "Hapus foto nota" (tanpa unggahan baru) → foto lama dihapus
            'hapus_foto_nota' => ['nullable', 'in:0,1'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'tanggal_masuk.required'        => 'Tanggal dan jam masuk wajib diisi.',
            'tanggal_masuk.date_format'     => 'Format tanggal masuk tidak valid.',
            'tanggal_masuk.before_or_equal' => 'Tanggal masuk tidak boleh melewati waktu sekarang.',
            'hapus_foto_nota.in'            => 'Pilihan hapus foto nota tidak valid.',
        ]);
    }
}