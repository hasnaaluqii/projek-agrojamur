<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ config('agro.nama_usaha') }} {{ $rekap['periode'] }} </title>
   
    <style>
        @page { margin: 16mm 14mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1A2A20; line-height: 1.4; }
        .kop { width: 100%; border-bottom: 2px solid #164A28; padding-bottom: 8px; margin-bottom: 10px; }
        .kop td { border: 0; padding: 0; vertical-align: middle; }
        .kop img { width: 48px; height: 48px; }
        .kop h1 { margin: 0; font-size: 16px; color: #164A28; }
        .kop p { margin: 2px 0 0; color: #4B5563; }
        h2 { font-size: 12px; margin: 14px 0 6px; color: #1A1D1B; }
        h3 { font-size: 10.5px; margin: 10px 0 5px; color: #1A1D1B; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th, td { border: 1px solid #D6DCD3; padding: 4px 6px; text-align: left; vertical-align: top; }
        thead th, tfoot th { background: #E6F4EC; }
        tbody th { background: #F6F7F4; font-weight: bold; }
        .text-right { text-align: right; }
        .kosong, .catatan { margin: 2px 0 6px; color: #4B5563; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .footer { margin-top: 18px; color: #4B5563; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if ($logo)
                <td style="width: 58px"><img src="{{ $logo }}" alt="Logo"> </td>
            @endif
            <td>
                <h1>{{ config('agro.nama_usaha') }}</h1>
                <p>{{ config('agro.alamat') }}</p>
                <p><strong>Laporan Rekapitulasi Bulanan, periode {{ $rekap['periode'] }}</strong></p>
            </td>
        </tr>
    </table>

    @include('reports._isi', ['rekap' => $rekap])

    <p class="footer">Dicetak {{ waktu_id($dicetak) }} oleh {{ $pencetak }}. </p>
</body>
</html>