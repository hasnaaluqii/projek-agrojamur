@extends('layouts.print')

@section('title', 'Laporan '.$rekap['periode'])

@section('periode', $rekap['periode'])

@push('styles')
    <style>
        h3 { font-family: 'Lora', Georgia, serif; font-size: 13px; margin: 12px 0 6px; }
        thead th, tfoot th { background: #E6F4EC; }
        tbody th { background: #F6F7F4; }
        .kosong, .catatan { margin: 2px 0 8px; color: #4B5563; }
        thead { display: table-header-group; }
        /* Layar HP: tabel lebar dapat digeser di dalam lembar, halaman tidak ikut melebar */
        /* Ukuran cetak A4 tidak berubah; hanya tampilan layar sempit yang dirapatkan. */
        @media screen and (max-width: 767.98px) {
            .sheet { padding: 16px 10px; }
            .kop { flex-wrap: wrap; }
            .tabel-geser { overflow-x: auto; }
            .tabel-geser table { font-size: 10.5px; }
            .tabel-geser th, .tabel-geser td { padding: 4px 3px; overflow-wrap: anywhere; }
        }
    </style>
@endpush

@section('content')
    <p><strong>Laporan Rekapitulasi Bulanan</strong></p>
    <div class="tabel-geser">
        @include('reports._isi', ['rekap' => $rekap])
    </div>
@endsection