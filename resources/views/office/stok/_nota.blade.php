{{--
    Thumbnail foto nota bahan masuk - Anggota 5.
    Ketuk untuk memperbesar (kas-stok.js membuka <dialog>); tanpa JavaScript tautan membuka gambar penuh.
    Data: $path (bahan_masuk.foto_nota), $judul (teks alt, contoh nama bahan) --}}
@if (! empty($path))
    <a href="{{ asset('storage/'.$path) }}" class="nota-thumb" data-nota-zoom target="_blank" rel="noopener"
       aria-label="Perbesar foto nota {{ $judul }}">
        <img src="{{ asset('storage/'.$path) }}" alt="Foto nota {{ $judul }}" loading="lazy" width="48" height="48">
    </a>
@endif