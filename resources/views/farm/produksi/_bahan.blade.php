{{--
    Daftar bahan yang terpotong otomatis saat baglog baru dibuat.
    Angka "butuh" diperbarui JavaScript saat stepper berubah (hanya pratinjau);
    pemotongan sebenarnya dihitung ulang di server oleh StokService.

    Data: $bahan (koleksi Bahan), $inputId (id input jumlah baglog baru),
          $lama (opsional: [id_bahan => jumlah dipakai lama] pada form edit)
--}}
@php
    $lama = $lama ?? [];
    $dipotong = $bahan->filter(fn ($b) => (float) $b->takaran_per_baglog > 0);
@endphp

<section class="card">
    <div class="card__head">
        <h2 class="card__title">Bahan yang terpakai</h2>
        <span class="card__subtitle">per baglog baru</span>
    </div>

    @if ($dipotong->isEmpty())
        <p class="form-hint">Takaran bahan per baglog belum diatur, jadi stok tidak dipotong.</p>
    @else
        <div class="bahan-list" data-bahan-preview="{{ $inputId }}" data-bahan-kembali="{{ $lama ? '1' : '0' }}">
            @foreach ($dipotong as $b)
                @php $stokTersedia = (float) $b->stok_saat_ini + (float) ($lama[$b->id] ?? 0); @endphp
                <div class="bahan-list__item"
                     data-takaran="{{ (float) $b->takaran_per_baglog }}" data-stok="{{ (float) $b->stok_saat_ini }}"
                     data-lama="{{ (float) ($lama[$b->id] ?? 0) }}" data-satuan="{{ $b->satuan }}">
                    <span class="bahan-list__name">{{ $b->nama_bahan }}</span>
                    <span class="bahan-list__butuh" data-butuh>0 {{ $b->satuan }}</span>
                    <span class="bahan-list__meta">
                        {{ angka($b->takaran_per_baglog) }} {{ $b->satuan }} per baglog,
                        stok {{ angka($stokTersedia) }} {{ $b->satuan }}{{ $b->isMenipis() ? ' (menipis)' : '' }}
                    </span>
                </div>
            @endforeach
        </div>
        <p class="form-hint">
            Stok dipotong otomatis saat disimpan. Jika ada bahan yang kurang, data tidak disimpan.
            Takaran awal perlu dikonfirmasi ke pemilik usaha.
        </p>
    @endif
</section>