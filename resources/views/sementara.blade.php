{{--
    Halaman sementara (Fase 1 – Anggota 1).

    Dipakai route placeholder di routes/*.php supaya menu navigasi
    sudah bisa diklik sebelum fitur aslinya selesai.

    Setiap anggota MENGGANTI baris route placeholder
    di blok miliknya.

    File ini dihapus setelah semua fitur digabung ke develop.
--}}

@extends('layouts.app')

@section('title', $judul ?? 'Segera Hadir')

@section('content')

    <x-app-header :title="$judul ?? 'Segera Hadir'" />

    <x-empty-state
        icon="hammer"
        title="Halaman ini sedang dikerjakan."
    >
        Fitur {{ $judul ?? 'ini' }} akan tersedia setelah
        anggota yang mengerjakannya menggabungkan
        branch-nya ke develop.
    </x-empty-state>

@endsection