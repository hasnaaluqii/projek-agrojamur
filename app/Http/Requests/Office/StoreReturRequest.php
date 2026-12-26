<?php

namespace App\Http\Requests\Office;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
/**
 * Validasi catat retur – Anggota 2.
 * - jenis_retur = Baglog : ganti rugi baglog rusak ke petani mitra (id_pesanan kosong).
 * - jenis_retur = Jamur : retur jamur dari pembeli, wajib terhubung ke pesanan (Anggota 4).
 * Sisa kg yang boleh diretur diperiksa ulang di controller dalam transaksi + lockForUpdate.
 * id_pengguna, tanggal_retur, status, dan nama pembeli (untuk retur Jamur) diisi server.
 */
class StoreReturRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses sudah dijaga middleware role:office,owner
    }

    protected function prepareForValidation(): void
    {
        $jumlah = $this->input('jumlah');

        $this->merge([
            'nama_pelanggan' => is_string($this->input('nama_pelanggan')) ? trim($this->input('nama_pelanggan')) : $this->input('nama_pelanggan'),
            'jumlah' => is_string($jumlah) ? str_replace(',', '.', trim($jumlah)) : $jumlah,
        ]);
    }

    public function rules(): array
    {
        $baglog = $this->input('jenis_retur') === 'Baglog';

        return [
            'jenis_retur' => ['required', Rule::in(['Baglog', 'Jamur'])],
            'nama_pelanggan' => $baglog
                ? ['required', 'string', 'min:2', 'max:100']
                : ['nullable', 'string', 'max:100'],
            'id_pesanan' => $baglog
                ? ['prohibited']
                : ['required', 'integer', 'exists:pesanan,id'],
            'jumlah' => $baglog
                ? ['required', 'integer', 'min:1', 'max:100000']
                : ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_retur.required' => 'Jenis retur wajib dipilih.',
            'jenis_retur.in' => 'Jenis retur harus Baglog atau Jamur.',
            'nama_pelanggan.required' => 'Nama petani mitra wajib diisi.',
            'nama_pelanggan.min' => 'Nama petani mitra minimal 2 huruf.',
            'nama_pelanggan.max' => 'Nama maksimal 100 karakter.',
            'id_pesanan.prohibited' => 'Retur baglog tidak terhubung ke pesanan.',
            'id_pesanan.required' => 'Pilih pesanan yang jamurnya diretur.',
            'id_pesanan.integer' => 'Pesanan yang dipilih tidak valid.',
            'id_pesanan.exists' => 'Pesanan yang dipilih tidak ditemukan.',
            'jumlah.required' => 'Jumlah retur wajib diisi.',
            'jumlah.integer' => 'Jumlah baglog rusak harus bilangan bulat.',
            'jumlah.numeric' => 'Jumlah jamur harus berupa angka.',
            'jumlah.decimal' => 'Jumlah jamur maksimal 2 angka di belakang koma.',
            'jumlah.min' => 'Jumlah retur harus lebih dari 0.',
            'jumlah.max' => 'Jumlah retur maksimal 100.000.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_retur' => 'Jenis retur',
            'nama_pelanggan' => 'Nama petani mitra',
            'id_pesanan' => 'Pesanan',
            'jumlah' => 'Jumlah',
        ];
    }
}