<?php

namespace App\Http\Requests\Farm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi form "Input Harian Petani" di layar Baglog & Panen (tambah produksi) – Anggota 2.
 * tanggal dan id_pengguna TIDAK diterima dari browser: diisi server di controller.
 * Kecukupan stok bahan diperiksa ulang oleh StokService di dalam transaksi.
 */
class StoreProduksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses sudah dijaga middleware role:farm,owner
    }

    protected function prepareForValidation(): void
    {
        // Kolom kosong dianggap 0; koma diterima sebagai pemisah desimal ("12,5" → "12.5")
        $this->merge([
            'jumlah_baglog_baru' => $this->angka('jumlah_baglog_baru'),
            'jumlah_baglog_rusak' => $this->angka('jumlah_baglog_rusak'),
            'berat_panen_kg' => $this->angka('berat_panen_kg'),
        ]);
    }

    public function rules(): array
    {
        return [
            'jumlah_baglog_baru' => ['required', 'integer', 'min:0', 'max:100000'],
            'jumlah_baglog_rusak' => ['required', 'integer', 'min:0', 'max:100000'],
            'berat_panen_kg' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100000'],
        ];
    }

    /** Minimal salah satu nilai lebih dari 0. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ((int) $this->input('jumlah_baglog_baru') === 0
                    && (int) $this->input('jumlah_baglog_rusak') === 0
                    && (float) $this->input('berat_panen_kg') == 0.0) {
                    $validator->errors()->add(
                        'jumlah_baglog_baru',
                        'Isi minimal salah satu: baglog baru, baglog rusak, atau berat panen.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah_baglog_baru.required' => 'Jumlah baglog baru wajib diisi.',
            'jumlah_baglog_baru.integer' => 'Jumlah baglog baru harus bilangan bulat.',
            'jumlah_baglog_baru.min' => 'Jumlah baglog baru tidak boleh negatif.',
            'jumlah_baglog_baru.max' => 'Jumlah baglog baru maksimal 100.000.',
            'jumlah_baglog_rusak.required' => 'Jumlah baglog rusak wajib diisi.',
            'jumlah_baglog_rusak.integer' => 'Jumlah baglog rusak harus bilangan bulat.',
            'jumlah_baglog_rusak.min' => 'Jumlah baglog rusak tidak boleh negatif.',
            'jumlah_baglog_rusak.max' => 'Jumlah baglog rusak maksimal 100.000.',
            'berat_panen_kg.required' => 'Berat panen wajib diisi.',
            'berat_panen_kg.numeric' => 'Berat panen harus berupa angka.',
            'berat_panen_kg.decimal' => 'Berat panen maksimal 2 angka di belakang koma.',
            'berat_panen_kg.min' => 'Berat panen tidak boleh negatif.',
            'berat_panen_kg.max' => 'Berat panen maksimal 100.000 Kg.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jumlah_baglog_baru' => 'Baglog baru',
            'jumlah_baglog_rusak' => 'Baglog rusak',
            'berat_panen_kg' => 'Berat panen',
        ];
    }

    protected function angka(string $kunci): mixed
    {
        $nilai = $this->input($kunci);

        if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
            return '0';
        }

        return is_string($nilai) ? str_replace(',', '.', trim($nilai)) : $nilai;
    }
}