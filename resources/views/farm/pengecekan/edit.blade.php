@extends('layouts.app')

@section('title', 'Ubah Pengecekan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pengecekan.css') }}?v={{ filemtime(public_path('css/modules/pengecekan.css')) }}">
@endpush

@php
    $evalSuhu = $sop->evaluasiSuhu(old('suhu_celsius', $cek->suhu_celsius));
    $evalLembap = $sop->evaluasiKelembapan(old('kelembapan_persen', $cek->kelembapan_persen));
    $disiram = (string) old('sudah_disiram', $cek->sudah_disiram ? '1' : '0');
@endphp

@section('content')
    <x-app-header title="Ubah Pengecekan"
                  :subtitle="$cek->kumbung->nama_kumbung.', dicatat '.($cek->pengguna?->namaDepan() ?? '-')" />

    <form method="POST" action="{{ route('farm.pengecekan.update', $cek) }}" class="stack" data-sop-form
          data-sop='@json($sop->batasUntukJs())'>
        @csrf
        @method('PUT')
        <input type="hidden" name="kembali_kumbung" value="{{ request('id_kumbung') }}">
        <input type="hidden" name="kembali_tanggal" value="{{ request('tanggal') }}">
        <input type="hidden" name="kembali_page" value="{{ request('page') }}">

        <div class="layout-split">
            <section class="card stack">
                <h2 class="card__title">Tempat dan waktu</h2>

                <div class="form-group">
                    <label class="form-label" for="id_kumbung">Kumbung</label>
                    <select id="id_kumbung" name="id_kumbung" class="form-control @error('id_kumbung') is-invalid @enderror">
                        @foreach ($daftarKumbung as $k)
                            <option value="{{ $k->id }}" @selected((string) old('id_kumbung', $cek->id_kumbung) === (string) $k->id)>{{ $k->nama_kumbung }}</option>
                        @endforeach
                    </select>
                    @error('id_kumbung') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="waktu_cek">Waktu cek</label>
                    <input type="datetime-local" id="waktu_cek" name="waktu_cek" step="60"
                           class="form-control @error('waktu_cek') is-invalid @enderror"
                           value="{{ str_replace(' ', 'T', (string) old('waktu_cek', $cek->waktu_cek->format('Y-m-d\TH:i'))) }}"
                           max="{{ now()->format('Y-m-d\TH:i') }}">
                    @error('waktu_cek') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <x-segmented name="sudah_disiram" label="Sudah disiram?" :value="$disiram" variant="light" :options="[
                    '0' => 'Belum',
                    '1' => 'Sudah',
                ]" />

                <div class="form-group">
                    <label class="form-label" for="waktu_siram">Waktu siram <small>(boleh kosong, diisi otomatis)</small></label>
                    <input type="datetime-local" id="waktu_siram" name="waktu_siram" step="60"
                           class="form-control @error('waktu_siram') is-invalid @enderror"
                           value="{{ str_replace(' ', 'T', (string) old('waktu_siram', $cek->waktu_siram?->format('Y-m-d\TH:i'))) }}"
                           max="{{ now()->format('Y-m-d\TH:i') }}">
                    @error('waktu_siram') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card form-cek">
                <div class="form-cek__head">
                    <h2 class="card__title">Angka dari alat ukur</h2>
                </div>

                <div class="panel-sop">
                    <x-stepper name="suhu_celsius" label="Suhu" unit="°C" class="stepper--panel"
                               :value="(float) $cek->suhu_celsius" step="0.5" max="60" inputmode="decimal"
                               :preset="[26, 28, 31]" preset-suffix="°C">
                        <x-slot:badge>
                            <x-badge :variant="$evalSuhu['variant']" data-eval-badge="suhu">{{ $evalSuhu['label'] }}</x-badge>
                        </x-slot:badge>
                    </x-stepper>

                    <x-stepper name="kelembapan_persen" label="Kelembapan" unit="%" class="stepper--panel"
                               :value="(float) $cek->kelembapan_persen" step="1" max="100" inputmode="decimal">
                        <x-slot:badge>
                            <x-badge :variant="$evalLembap['variant']" data-eval-badge="kelembapan">{{ $evalLembap['label'] }}</x-badge>
                        </x-slot:badge>
                    </x-stepper>
                </div>

                <p class="form-hint">Status aman atau panas dihitung ulang setelah disimpan.</p>
            </section>
        </div>

        <div class="form-actions">
            <x-pill-button variant="outline" :href="route('farm.pengecekan.index', request()->only(['id_kumbung', 'tanggal', 'page']))">Batal</x-pill-button>
            <x-pill-button icon="save" loading-text="Menyimpan...">Simpan Perubahan</x-pill-button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/pengecekan.js') }}?v={{ filemtime(public_path('js/modules/pengecekan.js')) }}"></script>
@endpush