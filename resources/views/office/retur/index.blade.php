{{--
    Retur Baglog (Ganti Baglog Rusak) dan Retur Jamur – fitur pendukung Anggota 2.
    Dua tab di atas (hasil usability testing): Retur Baglog | Retur Jamur, lalu daftar retur.
    Controller: Office\ReturController. Role: office, owner.
--}}
@extends('layouts.app')

@section('title', 'Retur')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/produksi.css') }}?v={{ filemtime(public_path('css/modules/produksi.css')) }}">
@endpush

@php
    $adaFilter = (bool) array_filter(\Illuminate\Support\Arr::only($filter, ['jenis', 'status']));
    $idPesananAwal = (string) old('id_pesanan', $pesananDipilih?->id);
@endphp

@section('content')
    <x-app-header title="Retur" subtitle="Ganti baglog rusak dan retur jamur" />

    <a href="{{ route('office.pesanan') }}" class="link-back">
        <i data-lucide="arrow-left"></i> Pesanan &amp; Retur
    </a>

    <div class="layout-split">
        {{-- ===== Kolom kiri: form retur dengan dua tab ===== --}}
        <section class="card stack" data-tabs>
            <div data-tab-switch>
                <x-segmented name="tab_retur" :value="$tabAwal" variant="light" aria-label="Jenis retur" :options="[
                    'Baglog' => 'Retur Baglog',
                    'Jamur' => 'Retur Jamur',
                ]" />
            </div>

            @error('jenis_retur')
                <p class="form-error">{{ $message }}</p>
            @enderror

            {{-- Tab Retur Baglog --}}
            <form method="POST" action="{{ route('office.retur.store') }}" class="stack" data-tab-panel="Baglog">
                @csrf
                <input type="hidden" name="jenis_retur" value="Baglog">

                <div class="row-wrap">
                    <h2 class="card__title">Ganti baglog rusak</h2>
                    <x-badge variant="info">Retur Garansi</x-badge>
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_pelanggan">Nama petani mitra</label>
                    <input type="text" id="nama_pelanggan" name="nama_pelanggan" maxlength="100"
                           class="form-control @error('nama_pelanggan') is-invalid @enderror"
                           value="{{ old('jenis_retur') === 'Baglog' ? old('nama_pelanggan') : '' }}"
                           placeholder="Contoh: Pak Darmo" autocomplete="off">
                    @error('nama_pelanggan') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <x-stepper name="jumlah" id="jumlah_baglog" label="Jumlah baglog rusak" hint="Diganti dengan baglog baru"
                           :value="old('jenis_retur') === 'Baglog' ? old('jumlah', 1) : 1" max="100000" />

                <x-pill-button loading-text="Memproses...">Proses Ganti Rugi</x-pill-button>
            </form>

            {{-- Tab Retur Jamur (terhubung ke pesanan) --}}
            <form method="POST" action="{{ route('office.retur.store') }}" class="stack" data-tab-panel="Jamur">
                @csrf
                <input type="hidden" name="jenis_retur" value="Jamur">

                <div class="row-wrap">
                    <h2 class="card__title">Retur jamur dari pembeli</h2>
                </div>

                @if ($daftarPesanan->isEmpty())
                    <p class="form-hint">Belum ada pesanan dalam 30 hari terakhir.</p>
                @else
                    <div class="form-group">
                        <label class="form-label" for="id_pesanan">Pesanan</label>
                        <select id="id_pesanan" name="id_pesanan" class="form-control @error('id_pesanan') is-invalid @enderror"
                                data-pilih-pesanan="#info-sisa">
                            <option value="">Pilih pesanan</option>
                            @foreach ($daftarPesanan as $ps)
                                <option value="{{ $ps->id }}" data-sisa="{{ $sisaPesanan[$ps->id] ?? 0 }}" @selected($idPesananAwal === (string) $ps->id)>
                                    {{ $ps->nama_pembeli }}, {{ tanggal_id($ps->tanggal_pesan) }}, {{ angka($ps->jumlah_kg) }} Kg
                                </option>
                            @endforeach
                        </select>
                        <p class="retur-sisa" id="info-sisa" aria-live="polite"></p>
                        @error('id_pesanan') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="jumlah_jamur">Jumlah jamur diretur (Kg)</label>
                        <input type="number" id="jumlah_jamur" name="jumlah" min="0.01" step="0.01" inputmode="decimal"
                               class="form-control @if (old('jenis_retur') === 'Jamur' && $errors->has('jumlah')) is-invalid @endif"
                               value="{{ old('jenis_retur') === 'Jamur' ? old('jumlah') : '' }}" placeholder="Contoh: 2,5">
                        @if (old('jenis_retur') === 'Jamur')
                            @error('jumlah') <p class="form-error">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <p class="form-hint">Nama pembeli diambil dari data pesanan.</p>

                    <x-pill-button loading-text="Menyimpan...">Simpan Retur Jamur</x-pill-button>
                @endif
            </form>
        </section>

        {{-- ===== Kolom kanan: daftar retur ===== --}}
        <div class="stack">
            <div class="grid-2">
                <x-stat-card label="Retur hari ini" :value="angka($hariIni['jumlah'])" caption="Baglog dan jamur" />
                <x-stat-card label="Masih diproses" :value="angka($hariIni['diproses'])" caption="Semua tanggal"
                             :caption-variant="$hariIni['diproses'] > 0 ? 'danger' : 'default'" />
            </div>

            <form method="GET" action="{{ route('office.retur.index') }}" class="filter-bar" data-no-loading>
                <div class="form-group">
                    <label class="form-label" for="f_jenis">Jenis</label>
                    <select id="f_jenis" name="jenis" class="form-control">
                        <option value="">Semua jenis</option>
                        @foreach (['Baglog', 'Jamur'] as $j)
                            <option value="{{ $j }}" @selected(($filter['jenis'] ?? '') === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="f_status">Status</label>
                    <select id="f_status" name="status" class="form-control">
                        <option value="">Semua status</option>
                        @foreach (['Diproses', 'Selesai'] as $s)
                            <option value="{{ $s }}" @selected(($filter['status'] ?? '') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-bar__actions">
                    <button type="submit" class="btn btn--outline btn--sm">Tampilkan</button>
                    @if ($adaFilter)
                        <a href="{{ route('office.retur.index') }}" class="btn btn--ghost btn--sm">Hapus filter</a>
                    @endif
                </div>
            </form>

            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Daftar retur</h2>
                    <span class="card__subtitle">{{ angka($data->total()) }} catatan</span>
                </div>

                @if ($data->isEmpty())
                    <x-empty-state image="foto-baglog.webp" image-alt="Baglog di rak kumbung"
                                   :title="$adaFilter ? 'Data tidak ditemukan.' : 'Belum ada catatan pada periode ini.'">
                        @if ($adaFilter)
                            Coba ganti jenis atau status.
                        @else
                            Retur yang dicatat muncul di sini.
                        @endif
                    </x-empty-state>
                @else
                    <div class="history">
                        @foreach ($data as $r)
                            @php
                                $satuan = $r->jenis_retur === 'Baglog' ? 'baglog' : 'Kg';
                                $judul = $r->nama_pelanggan.', '.angka($r->jumlah).' '.$satuan;
                            @endphp
                            <x-history-item :title="$judul"
                                            :meta="waktu_id($r->tanggal_retur).', oleh '.($r->pengguna?->nama_lengkap ?? '-')">
                                <div class="badge-row">
                                    @if ($r->jenis_retur === 'Baglog')
                                        <x-badge variant="info">Retur Garansi</x-badge>
                                    @else
                                        <x-badge variant="muted">Retur Jamur</x-badge>
                                    @endif
                                    <x-badge :variant="$r->status === 'Selesai' ? 'success' : 'warning'">{{ $r->status }}</x-badge>
                                </div>
                                @if ($r->status === 'Diproses')
                                    <form method="POST" action="{{ route('office.retur.selesai', $r) }}" class="retur-aksi">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn--outline btn--sm">Tandai Selesai</button>
                                    </form>
                                @endif

                                <x-slot:actions>
                                    <form method="POST" action="{{ route('office.retur.destroy', $r) }}"
                                          data-confirm="Retur {{ $judul }} ({{ waktu_id($r->tanggal_retur) }}) akan dihapus."
                                          data-confirm-title="Hapus data retur?" data-confirm-button="Ya, hapus" data-confirm-variant="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus retur {{ $r->nama_pelanggan }}" title="Hapus">
                                            <i data-lucide="trash-2"></i>
                                        </button>
                                    </form>
                                </x-slot:actions>
                            </x-history-item>
                        @endforeach
                    </div>
                @endif
            </section>

            {{ $data->links() }}
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/produksi.js') }}?v={{ filemtime(public_path('js/modules/produksi.js')) }}"></script>
@endpush