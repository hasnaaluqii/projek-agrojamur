{{--
    Field form transaksi kas (tambah dan ubah) - Anggota 5.
    Data: $kategori (array dari config agro), $kas (opsional, saat ubah)
--}}
@php
    $kas = $kas ?? null;
    $kategoriLama = old('kategori', $kas?->kategori);
    $nominalLama = old('nominal', $kas ? (int) $kas->nominal : null);
    $nominalTampil = $nominalLama !== null && $nominalLama !== '' ? number_format((int) preg_replace('/\D/', '', (string) $nominalLama), 0, ',', '.') : '';
    $waktuLama = old('waktu_transaksi', ($kas?->waktu_transaksi ?? now())->format('Y-m-d\TH:i'));
@endphp

<fieldset class="form-group">
    <legend class="form-label">Pilih kategori <span class="text-danger"> (wajib diisi)</span></legend>
    <div class="pilih-kategori @error('kategori') is-invalid @enderror">
        @foreach ($kategori as $nilai => $info)
            <div class="pilih-kategori__item">
                <input type="radio" name="kategori" id="kategori_{{ $loop->index }}" value="{{ $nilai }}"
                       @checked($kategoriLama === $nilai) required>
                <label for="kategori_{{ $loop->index }}">{{ $info['label'] ?? $nilai }}</label>
            </div>
        @endforeach
    </div>
    @error('kategori') <p class="form-error">{{ $message }}</p> @enderror </fieldset>

<div class="form-group">
    <label class="form-label" for="nominal">Jumlah pengeluaran</label>
    <div class="input-rupiah input-rupiah--besar">
        <span class="input-rupiah__prefix">Rp</span>
        <input type="text" id="nominal" name="nominal" inputmode="numeric" autocomplete="off" data-rupiah
               class="form-control @error('nominal') is-invalid @enderror" value="{{ $nominalTampil }}"
               placeholder="0" maxlength="13" required>
    </div>
    <div class="quick-chips">
        <span class="quick-chips__label">Cepat:</span>
        <button type="button" class="quick-chip" data-rupiah-add="50000" data-target="#nominal">+50rb</button>
        <button type="button" class="quick-chip" data-rupiah-add="100000" data-target="#nominal">+100rb</button>
        <button type="button" class="quick-chip" data-rupiah-add="200000" data-target="#nominal">+200rb</button>
    </div>
    @error('nominal') <p class="form-error">{{ $message }}</p> @enderror </div>

<div class="form-group">
    <label class="form-label" for="keterangan">Keterangan singkat</label>
    <input type="text" id="keterangan" name="keterangan" maxlength="255"
           class="form-control @error('keterangan') is-invalid @enderror"
           value="{{ old('keterangan', $kas?->keterangan) }}" placeholder="Contoh: Beli 2 sak bekatul"
           data-wajib-jika-lainnya @required($kategoriLama === \App\Http\Requests\Office\StoreTransaksiKasRequest::KATEGORI_LAINNYA)>
    <p class="form-hint">Wajib diisi jika kategori Lainnya dipilih.</p>
    @error('keterangan') <p class="form-error">{{ $message }}</p> @enderror </div>

<div class="form-group">
    <label class="form-label" for="waktu_transaksi">Waktu pengeluaran</label>
    <input type="datetime-local" id="waktu_transaksi" name="waktu_transaksi"
           class="form-control @error('waktu_transaksi') is-invalid @enderror"
           value="{{ $waktuLama }}" max="{{ now()->format('Y-m-d\TH:i') }}" required>
    @error('waktu_transaksi') <p class="form-error">{{ $message }}</p> @enderror
</div>