@php $tambahan = $tambahan ?? []; @endphp

<form method="GET" action="{{ route($route) }}" class="pilih-kumbung" data-auto-submit data-no-loading>
    @foreach ($tambahan as $kunci => $nilai)
        <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
    @endforeach

    <label for="pilih_kumbung" class="pilih-kumbung__label">Kumbung yang dicek</label>
    <div class="pilih-kumbung__field">
        <select id="pilih_kumbung" name="kumbung" class="pilih-kumbung__select">
            @foreach ($daftarKumbung as $k)
                <option value="{{ $k->id }}" @selected($k->id === $kumbung->id)>
                    {{ $k->nama_kumbung }}{{ $k->status === 'Kosong' ? ' (kosong)' : '' }}
                </option>
            @endforeach
        </select>
        <i data-lucide="chevron-down" class="pilih-kumbung__caret" aria-hidden="true"></i>
    </div>
    <noscript><button type="submit" class="btn btn--outline btn--sm">Tampilkan</button></noscript>
</form>