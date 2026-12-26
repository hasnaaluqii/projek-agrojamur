@php
    $durasiDetik = (int) config('agro.durasi_kukusan_menit', 480) * 60;
    $sisa = $sesi ? $sesi->sisaDetik() : $durasiDetik;
    $status = $sesi?->status ?? 'Siap';
    $habis = $sesi && $status === 'Berjalan' && $sisa === 0;
    $format = sprintf('%02d:%02d:%02d', intdiv($sisa, 3600), intdiv($sisa % 3600, 60), $sisa % 60);
    $jamTarget = (int) config('agro.durasi_kukusan_menit', 480) / 60;

    $alasanJeda = null;
    if ($sesi && $status === 'Dijeda' && $sesi->catatan) {
        $baris = collect(explode("\n", $sesi->catatan))->filter(fn ($b) => str_contains($b, 'Jeda:'))->last();
        $alasanJeda = $baris ? trim(\Illuminate\Support\Str::after($baris, 'Jeda:')) : null;
    }
@endphp

<section class="timer-card" id="timer-kukusan"
         data-timer
         data-status="{{ $status }}"
         data-sisa="{{ $sisa }}"
         data-status-url="{{ route('farm.kukusan.status') }}">
    <div class="timer-card__head">
        <h2 class="timer-card__title">Timer Kukusan {{ $jamTarget }} Jam</h2>
        <span class="timer-card__sub">Sterilisasi baglog</span>
    </div>

    <div class="timer-card__display">
        <p class="timer-card__time mono" data-timer-display aria-live="polite">{{ $format }}</p>
        <p class="timer-card__caption" data-timer-caption>
            @if ($habis)
                Waktu sterilisasi habis. Matikan api, lalu tekan Konfirmasi Selesai Kukus.
            @elseif ($status === 'Dijeda')
                Dijeda{{ $alasanJeda ? ': '.$alasanJeda : '' }}
            @elseif ($status === 'Berjalan')
                Sisa waktu sterilisasi
            @else
                Belum ada sterilisasi yang berjalan
            @endif
        </p>
    </div>

    @error('alasan')
        <p class="timer-card__error" role="alert">{{ $message }}</p>
    @enderror

    <div class="timer-card__controls" data-timer-controls @if ($habis) hidden @endif>

        @if ($sesi && $status === 'Berjalan')
            <form method="POST" action="{{ route('farm.kukusan.jeda', $sesi) }}" data-jeda-form>
                @csrf
                <input type="hidden" name="alasan" value="">
                <button type="submit" class="timer-btn" title="Jeda (hanya darurat)">
                    Jeda
                </button>
            </form>
        @else
            <button type="button" class="timer-btn" disabled>Jeda</button>
        @endif

        @if (! $sesi)
            <form method="POST" action="{{ route('farm.kukusan.mulai') }}"
                  data-confirm="Hitung mundur {{ $jamTarget }} jam dimulai sekarang dan tetap berjalan walau HP ditutup." data-confirm-title="Mulai sterilisasi?"
                  data-confirm-button="Ya, mulai">
                @csrf
                <button type="submit" class="timer-btn timer-btn--play">Mulai</button>
            </form>
        @elseif ($status === 'Dijeda')
            <form method="POST" action="{{ route('farm.kukusan.lanjut', $sesi) }}">
                @csrf
                <button type="submit" class="timer-btn timer-btn--play">Lanjut</button>
            </form>
        @else
            <button type="button" class="timer-btn timer-btn--play is-running" disabled>
                Berjalan
            </button>
        @endif

        @if ($sesi)
            <form method="POST" action="{{ route('farm.kukusan.reset', $sesi) }}"
                  data-confirm="Sesi sterilisasi ini dicatat batal dan timer kembali ke awal."
                  data-confirm-title="Reset timer?" data-confirm-button="Ya, reset" data-confirm-variant="danger">
                @csrf
                <button type="submit" class="timer-btn">Reset</button>
            </form>
        @else
            <button type="button" class="timer-btn" disabled>Reset</button>
        @endif
    </div>

    @if ($sesi && $status === 'Berjalan')
        <form method="POST" action="{{ route('farm.kukusan.selesai', $sesi) }}" class="timer-card__done"
              data-timer-done @unless ($habis) hidden @endunless>
            @csrf
            <x-pill-button variant="white" icon="check">Konfirmasi Selesai Kukus</x-pill-button>
        </form>
    @endif

    <div class="timer-card__foot">
        @if ($sesi)
            <span>Mulai pukul {{ jam_id($sesi->waktu_mulai) }} oleh {{ $sesi->pengguna?->namaDepan() }}</span>
        @else
            <span>Tekan Mulai saat sterilisasi dimulai</span>
        @endif
        <a href="{{ route('farm.kukusan.index') }}">Riwayat <i data-lucide="chevron-right"></i></a>
    </div>
</section>