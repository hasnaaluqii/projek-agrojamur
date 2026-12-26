<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js" defer></script>

@php
    $flashAgro = [
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
        'invalid' => $errors->any()
            ? 'Periksa kembali isian yang ditandai merah.'
            : null,
    ];
@endphp

<script>
    window.AGRO_FLASH = @json($flashAgro);
</script>

<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>

@stack('scripts')