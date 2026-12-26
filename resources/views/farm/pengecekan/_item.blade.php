@php
    $sop = app(\App\Services\SopEvaluator::class);
    $evS = $sop->evaluasiSuhu($r->suhu_celsius);
    $evK = $sop->evaluasiKelembapan($r->kelembapan_persen);
    $perlu = $sop->perluDisiram($r->suhu_celsius, $r->kelembapan_persen);
    $waktu = ($denganTanggal ?? false) ? waktu_id($r->waktu_cek) : 'pukul '.jam_id($r->waktu_cek);
    $semuaIdeal = $evS['label'] === 'Ideal' && $evK['label'] === 'Ideal';
@endphp

<x-history-item
    icon="thermometer"
    :variant="$perlu && ! $r->sudah_disiram ? 'warning' : 'default'"
    :title="$r->kumbung->nama_kumbung.' — '.angka($r->suhu_celsius, 1).' °C / '.angka($r->kelembapan_persen, 1).'%'"
    :meta="($r->pengguna?->nama_lengkap ?? '-').', '.$waktu"
    data-eval="{{ $semuaIdeal ? 'ideal' : 'tidak-ideal' }}">
    <div class="badge-row">
        @if ($perlu && ! $r->sudah_disiram)
            <x-badge variant="danger">Perlu Disiram</x-badge>
        @elseif ($r->sudah_disiram)
            <x-badge variant="info">Disiram {{ $r->waktu_siram?->format('H:i') }}</x-badge>
        @endif

        @if ($semuaIdeal)
            <x-badge variant="success">Ideal</x-badge>
        @else
            @if ($evS['label'] !== 'Ideal')
                <x-badge :variant="$evS['variant']">Suhu {{ strtolower($evS['label']) }}</x-badge>
            @endif
            @if ($evK['label'] !== 'Ideal')
                <x-badge :variant="$evK['variant']">Kelembapan {{ strtolower($evK['label']) }}</x-badge>
            @endif
        @endif
    </div>

    <x-slot:actions>
        <a href="{{ route('farm.pengecekan.edit', ['pengecekan' => $r] + request()->only(['id_kumbung', 'tanggal', 'page'])) }}"
           class="icon-btn" aria-label="Ubah pengecekan {{ $r->kumbung->nama_kumbung }}" title="Ubah">
            <i data-lucide="pencil"></i>
        </a>
        <form method="POST" action="{{ route('farm.pengecekan.destroy', $r) }}"
              data-confirm="Catatan {{ $r->kumbung->nama_kumbung }} ({{ waktu_id($r->waktu_cek) }}) akan dihapus dan tidak bisa dikembalikan."
              data-confirm-title="Hapus catatan ini?" data-confirm-button="Ya, hapus" data-confirm-variant="danger">
            @csrf
            @method('DELETE')
            <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus pengecekan {{ $r->kumbung->nama_kumbung }}" title="Hapus">
                <i data-lucide="trash-2"></i>
            </button>
        </form>
    </x-slot:actions>
</x-history-item>