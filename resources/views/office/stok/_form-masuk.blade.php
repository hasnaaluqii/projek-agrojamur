{{--
    Field form bahan masuk (tambah dan ubah) - Anggota 5.
    Data: $bahan (koleksi Bahan), $masuk (opsional, saat ubah)
--}}
@php
    $masuk = $masuk ?? null;
    $idLama = (string) old('id_bahan', $masuk?->id_bahan);
    $catatLama = old('catat_pengeluaran', $masuk?->transaksiKas ? '1' : '0') === '1';
    $nominalLama = old('nominal', $masuk?->transaksiKas ? (int) $masuk->transaksiKas->nominal : null);
    $nominalTampil = $nominalLama !== null && $nominalLama !== '' ? number_format((int) preg_replace('/\D/', '', (string) $nominalLama), 0, ',', '.') : '';
    $jumlahLama = old('jumlah', $masuk ? rtrim(rtrim(number_format((float) $masuk->jumlah, 2, ',', ''), '0'), ',') : '');
@endphp

<div class="form-group">
    <label class="form-label" for="id_bahan">Jenis bahan</label>
    <select id="id_bahan" name="id_bahan" class="form-control @error('id_bahan') is-invalid @enderror"
            data-pilih-bahan="#satuan_masuk" required>
        <option value="" data-satuan="">Pilih bahan</option>
        @foreach ($bahan as $b)
            <option value="{{ $b->id }}" data-satuan="{{ $b->satuan }}" @selected($idLama === (string) $b->id)>
                {{ $b->nama_bahan }} ({{ $b->satuan }})
            </option>
        @endforeach
    </select>
    @error('id_bahan') <p class="form-error">{{ $message }}</p> @enderror </div>

<div class="form-group">
    <label class="form-label" for="jumlah">Jumlah masuk</label>
    <div class="input-satuan">
        <input type="text" id="jumlah" name="jumlah" inputmode="decimal" autocomplete="off" maxlength="9"
               class="form-control @error('jumlah') is-invalid @enderror" value="{{ $jumlahLama }}" placeholder="0" required>
        <span class="input-satuan__label" id="satuan_masuk"></span>
    </div>
    @error('jumlah') <p class="form-error">{{ $message }}</p> @enderror </div>

<input type="hidden" name="catat_pengeluaran" value="0">
<label class="cek-baris">
    <input type="checkbox" name="catat_pengeluaran" value="1" @checked($catatLama) data-catat-beli="#kolom_nominal_beli">
    Catat sebagai pengeluaran (Beli Bahan)
</label>
@error('catat_pengeluaran') <p class="form-error">{{ $message }}</p> @enderror

<div class="form-group" id="kolom_nominal_beli" data-nominal-beli>
    <label class="form-label" for="nominal_beli">Nominal pembelian</label>
    <div class="input-rupiah">
        <span class="input-rupiah__prefix">Rp</span>
        <input type="text" id="nominal_beli" name="nominal" inputmode="numeric" autocomplete="off" data-rupiah maxlength="13"
               class="form-control @error('nominal') is-invalid @enderror" value="{{ $nominalTampil }}" placeholder="0">
    </div>
    <p class="form-hint">Tercatat di kas sebagai uang keluar kategori Beli Bahan.</p>
    @error('nominal') <p class="form-error">{{ $message }}</p> @enderror </div>

<div class="form-group">
    <label class="form-label" for="foto_nota">Foto nota (opsional)</label>
    @if ($masuk?->foto_nota)
        <div class="nota-sekarang">
            @include('office.stok._nota', ['path' => $masuk->foto_nota, 'judul' => $masuk->bahan?->nama_bahan])
            <label class="cek-baris">
                <input type="hidden" name="hapus_foto_nota" value="0">
                <input type="checkbox" name="hapus_foto_nota" value="1" @checked(old('hapus_foto_nota') === '1')>
                Hapus foto nota
            </label>
        </div>
    @endif
    <input type="file" id="foto_nota" name="foto_nota" accept="image/jpeg,image/png,image/webp"
           class="form-control @error('foto_nota') is-invalid @enderror">
    <p class="form-hint">JPG, PNG, atau WEBP, maksimal 2 MB.{{ $masuk?->foto_nota ? ' Unggah foto baru untuk mengganti foto lama.' : '' }}</p>
    @error('foto_nota') <p class="form-error">{{ $message }}</p> @enderror
    @error('hapus_foto_nota') <p class="form-error">{{ $message }}</p> @enderror
</div>