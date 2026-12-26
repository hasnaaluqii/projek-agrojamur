<?php
 
namespace App\Http\Requests\Office;
 
use App\Models\Bahan;
use App\Services\StokService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
 
/**
 * Validasi Catat Bahan Masuk – Anggota 5 (Stok Gudang).
 * Opsional: catat_pengeluaran = 1 → nominal wajib, dibuat kas Keluar kategori Beli Bahan.
 */
class StoreBahanMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role:office,owner
    }
 
    protected function prepareForValidation(): void
    {
        $data = [
            'catat_pengeluaran' => $this->boolean('catat_pengeluaran') ? '1' : '0',
        ];
 
        if ($this->has('jumlah')) {
            $data['jumlah'] = str_replace(',', '.', trim((string) $this->input('jumlah')));
        }
 
        if ($this->has('nominal')) {
            $data['nominal'] = self::bersihkanRupiah($this->input('nominal'));
        }
 
        $this->merge($data);
    }
 
    /** "Rp 150.000" / "150.000" → "150000"; nilai lain dibiarkan agar ditolak aturan integer. */
    public static function bersihkanRupiah(mixed $nilai): string
    {
        $n = str_replace(' ', '', trim(preg_replace('/^rp\.?/i', '', trim((string) $nilai))));
 
        return preg_match('/^\d{1,3}(\.\d{3})+$/', $n) ? str_replace('.', '', $n) : $n;
    }
 
    public function rules(): array
    {
        return [
            'id_bahan'          => ['required', 'integer', 'exists:bahan,id'],
            'jumlah'            => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999'],
            'catat_pengeluaran' => ['required', 'in:0,1'],
            'nominal'           => ['exclude_unless:catat_pengeluaran,1', 'required', 'integer', 'min:1', 'max:1000000000'],
            // Foto nota opsional; disimpan dengan nama acak (store()) di storage/app/public/nota
            'foto_nota'         => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
 
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->routeIs('*.update')) {
                    return;
                }
                $bahan = Bahan::find($this->input('id_bahan'));
                if ($bahan && (float) $bahan->stok_saat_ini + (float) $this->input('jumlah') > StokService::STOK_MAKS) {
                    $validator->errors()->add('jumlah', 'Stok '.$bahan->nama_bahan.' akan melebihi batas penyimpanan 999.999,99 '.$bahan->satuan.'.');
                }
            },
        ];
    }
 
    public function messages(): array
    {
        return [
            'id_bahan.required'    => 'Pilih jenis bahan.',
            'id_bahan.integer'     => 'Jenis bahan tidak valid.',
            'id_bahan.exists'      => 'Jenis bahan tidak ditemukan.',
            'jumlah.required'      => 'Jumlah bahan masuk wajib diisi.',
            'jumlah.numeric'       => 'Jumlah bahan masuk harus berupa angka.',
            'jumlah.decimal'       => 'Jumlah bahan masuk maksimal 2 angka di belakang koma.',
            'jumlah.min'           => 'Jumlah bahan masuk harus lebih dari 0.',
            'jumlah.max'           => 'Jumlah bahan masuk maksimal 99.999 per catatan.',
            'catat_pengeluaran.in' => 'Pilihan catat pengeluaran tidak valid.',
            'nominal.required'     => 'Isi nominal pembelian jika dicatat sebagai pengeluaran.',
            'nominal.integer'      => 'Nominal harus berupa angka rupiah tanpa koma.',
            'nominal.min'          => 'Nominal pembelian harus lebih dari 0.',
            'nominal.max'          => 'Nominal pembelian maksimal Rp 1.000.000.000.',
            'foto_nota.file'       => 'Foto nota gagal diunggah.',
            'foto_nota.image'      => 'Foto nota harus berupa gambar.',
            'foto_nota.mimes'      => 'Foto nota harus berformat JPG, PNG, atau WEBP.',
            'foto_nota.max'        => 'Ukuran foto nota maksimal 2 MB.',
            'foto_nota.uploaded'   => 'Foto nota gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }
}