@php
    $p = $pesanan ?? null;
    $nilaiKg = $p ? (float) $p->jumlah_kg : 0;
    $nilaiHarga = old('harga_per_kg', $p ? (int) $p->harga_per_kg : $hargaAwal);
@endphp

<div class="form-group">
    <label class="form-label" for="nama_pembeli">Nama pembeli</label>
    <input type="text" id="nama_pembeli" name="nama_pembeli" maxlength="100" autocomplete="off"
           class="form-control @error('nama_pembeli') is-invalid @enderror"
           value="{{ old('nama_pembeli', $p?->nama_pembeli) }}" placeholder="Contoh: Warung Bu Dewi">
    @error('nama_pembeli') <p class="form-error">{{ $message }}</p> @enderror </div>

<x-stepper name="jumlah_kg" label="Jumlah jamur" unit="Kg" hint="Berat jamur yang dipesan"
           :value="$nilaiKg" step="0.5" max="100000" inputmode="decimal"
           :quick="[5, 10]" quick-suffix=" kg" />

<div class="form-group">
    <label class="form-label" for="harga_per_kg">Harga per Kg</label>
    <div class="input-rupiah">
        <span class="input-rupiah__prefix" aria-hidden="true">Rp</span>
        <input type="text" id="harga_per_kg" name="harga_per_kg" inputmode="numeric" autocomplete="off" data-rupiah
               class="form-control @error('harga_per_kg') is-invalid @enderror"
               value="{{ $nilaiHarga }}" placeholder="2.000">
    </div>
    <p class="form-hint">Harga awal {{ rupiah($hargaAwal ?? config('agro.harga_jamur_per_kg')) }} per Kg, boleh diubah untuk pesanan ini. </p>
    @error('harga_per_kg') <p class="form-error">{{ $message }}</p> @enderror </div>

<x-segmented name="metode_kirim" label="Metode kirim" variant="light" :value="$p?->metode_kirim ?? 'Ambil Sendiri'" :options="[
    'Ambil Sendiri' => 'Ambil Sendiri',
    'Gojek Grab' => 'Gojek/Grab',
    'Kirim Paket' => 'Kirim Paket',
]" />

<x-segmented name="status_bayar" label="Status bayar" variant="light" :value="$p?->status_bayar ?? 'Lunas'" :options="[
    'Lunas' => 'Lunas',
    'Belum' => 'Belum',
]" />

<div class="total-bayar" data-total-pesanan aria-live="polite">
    <span class="total-bayar__label">Total pembayaran</span>
    <strong class="total-bayar__nilai" data-total-nilai>{{ rupiah((float) str_replace(',', '.', (string) old('jumlah_kg', $nilaiKg)) * (int) preg_replace('/\D/', '', (string) $nilaiHarga)) }}</strong>
    <span class="total-bayar__rumus" data-total-rumus></span>
</div>
<p class="form-hint">Pesanan Lunas otomatis tercatat sebagai uang masuk (kategori Penjualan).</p>