<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Versi Cetak') – {{ config('agro.nama_usaha') }} </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Source+Sans+3:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">

    <style>
        @page { size: A4; margin: 16mm 14mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0; background: #EEF1EC; color: #1A2A20;
            font-family: 'Source Sans 3', Arial, sans-serif; font-size: 12px; line-height: 1.45;
        }
        .print-toolbar {
            position: sticky; top: 0; display: flex; gap: 8px; justify-content: center;
            padding: 12px; background: #164A28;
        }
        .print-toolbar button, .print-toolbar a {
            min-height: 44px; padding: 10px 20px; border-radius: 999px; border: 0;
            font: inherit; font-weight: 800; font-size: 14px; cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center;
        }
        .print-toolbar button { background: #fff; color: #164A28; }
        .print-toolbar a { background: rgba(255,255,255,.15); color: #fff; }
        .sheet {
            width: 210mm; max-width: 100%; min-height: 297mm; margin: 16px auto; padding: 16mm 14mm;
            background: #fff; box-shadow: 0 6px 24px rgba(16,56,30,.12);
        }
        .kop { display: flex; align-items: center; gap: 14px; border-bottom: 3px solid #164A28; padding-bottom: 10px; margin-bottom: 16px; }
        .kop img { width: 56px; height: 56px; }
        .kop h1 { margin: 0; font-family: 'Lora', Georgia, serif; font-size: 20px; color: #1A1D1B; }
        .kop p { margin: 2px 0 0; color: #6B7280; }
        h2 { font-family: 'Lora', Georgia, serif; font-size: 14px; margin: 18px 0 8px; color: #1A1D1B; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #D6DCD3; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #E6F4EC; font-weight: 800; }
        .text-right { text-align: right; }
        .footer-cetak { margin-top: 24px; font-size: 11px; color: #6B7280; }
        @media print {
            body { background: #fff; }
            .print-toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            tr { page-break-inside: avoid; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="print-toolbar">
        <button type="button" onclick="window.print()">Cetak Halaman</button>
        <a href="{{ url()->previous() }}">Kembali</a>
    </div>

    <div class="sheet">
        <header class="kop">
            <img src="{{ logo_url() }}" alt="Logo {{ config('agro.nama_usaha') }}">
            <div>
                <h1>{{ config('agro.nama_usaha') }}</h1>
                <p>{{ config('agro.alamat') }}</p>
                @hasSection('periode')
                    <p><strong>Periode: @yield('periode')</strong></p>
                @endif
            </div>
        </header>

        @yield('content')

        <p class="footer-cetak">
            Dicetak {{ waktu_id(now()) }} oleh {{ auth()->user()?->nama_lengkap ?? '-' }}
        </p>
    </div>
</body>
</html>