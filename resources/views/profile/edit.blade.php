@extends('layouts.app')

@section('title', 'Profil & Akun')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/profil.css') }}?v={{ filemtime(public_path('css/modules/profil.css')) }}">
@endpush

@php
    $subjudul = $user->isOwner()
        ? 'Profil Owner, '.config('agro.nama_unit')
        : $user->jabatan.', '.config('agro.nama_unit');
@endphp

@section('content')
    <x-app-header title="Profil Saya" :subtitle="'Akses: '.$user->labelRole()" :user-chip="false" />

    <div class="profil-grid">

        <section class="card profil-hero">
            <div class="profil-hero__avatar">
                @if ($user->foto_profil)
                    <img src="{{ $user->fotoUrl() }}" alt="Foto profil {{ $user->nama_lengkap }}">
                @else
                    <span aria-hidden="true">{{ $user->inisial() }}</span>
                @endif
            </div>

            <div class="profil-hero__text">
                <h2 class="profil-hero__name">{{ $user->nama_lengkap }}</h2>
                <p class="profil-hero__role">{{ $subjudul }}</p>

                <form method="POST" action="{{ route('profil.foto') }}" enctype="multipart/form-data" data-foto-form>
                    @csrf
                    <input type="file" id="foto_profil" name="foto_profil" class="sr-only"
                           accept="image/jpeg,image/png,image/webp" data-foto-input>
                    <label for="foto_profil" class="profil-hero__ubah" data-foto-label>
                        <span>Ganti foto</span>
                    </label>
                    <noscript><button type="submit" class="btn btn--outline btn--sm">Unggah</button></noscript>
                </form>
                <p class="form-hint">JPG, PNG, atau WEBP, paling besar 2 MB.</p>
                @error('foto_profil')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <dl class="profil-hero__info">
                <div><dt>Bergabung</dt><dd>{{ tanggal_id($user->created_at) }}</dd></div>
                <div><dt>Status akun</dt><dd><x-badge :variant="$user->status_aktif ? 'success' : 'muted'">{{ $user->status_aktif ? 'Aktif' : 'Nonaktif' }}</x-badge></dd></div>
            </dl>
        </section>

        <form method="POST" action="{{ route('profil.update') }}" class="stack" id="form-profil" autocomplete="off">
            @csrf
            @method('PUT')

            <section class="card stack">
                <h2 class="card__title">Data diri</h2>

                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="100" required
                           class="form-control @error('nama_lengkap') is-invalid @enderror"
                           value="{{ old('nama_lengkap', $user->nama_lengkap) }}" autocomplete="name">
                    @error('nama_lengkap') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Nama pengguna (untuk masuk)</label>
                    <input type="text" id="username" name="username" maxlength="50" required
                           class="form-control @error('username') is-invalid @enderror"
                           value="{{ old('username', $user->username) }}" autocapitalize="none" spellcheck="false" autocomplete="username">
                    @error('username') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_whatsapp">Nomor WhatsApp</label>
                    <input type="tel" id="no_whatsapp" name="no_whatsapp" maxlength="20" required inputmode="numeric"
                           class="form-control @error('no_whatsapp') is-invalid @enderror"
                           value="{{ old('no_whatsapp', $user->no_whatsapp) }}" placeholder="08xxxxxxxxxx" autocomplete="tel">
                    @error('no_whatsapp') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <div class="row-between">
                        <label class="form-label" for="divisi_terkunci">Divisi kerja</label>
                        <span class="chip-lock">Terkunci Sistem</span>
                    </div>
                    <input type="text" id="divisi_terkunci" class="form-control" value="{{ $user->labelDivisi() }}" readonly disabled
                           aria-describedby="divisi_hint">
                    <p class="form-hint" id="divisi_hint">Jabatan: {{ $user->jabatan }}. Divisi hanya bisa diganti oleh Owner.</p>
                </div>
            </section>

            <section class="card stack">
                <div>
                    <h2 class="card__title">Ganti kata sandi</h2>
                    <p class="form-hint">Biarkan kosong kalau tidak ingin mengganti.</p>
                </div>

                <div class="form-group">
                    <label class="form-label" for="sandi_lama">Sandi lama</label>
                    <div class="input-group">
                        <input type="password" id="sandi_lama" name="sandi_lama" autocomplete="current-password"
                               class="form-control @error('sandi_lama') is-invalid @enderror">
                        <button type="button" class="input-group__btn" data-toggle-password="#sandi_lama" aria-label="Tampilkan kata sandi"><i data-lucide="eye"></i></button>
                    </div>
                    @error('sandi_lama') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid-2 profil-sandi">
                    <div class="form-group">
                        <label class="form-label" for="sandi_baru">Sandi baru</label>
                        <div class="input-group">
                            <input type="password" id="sandi_baru" name="sandi_baru" autocomplete="new-password" minlength="8"
                                   class="form-control @error('sandi_baru') is-invalid @enderror" placeholder="Minimal 8 huruf">
                            <button type="button" class="input-group__btn" data-toggle-password="#sandi_baru" aria-label="Tampilkan kata sandi"><i data-lucide="eye"></i></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sandi_baru_confirmation">Ulangi sandi baru</label>
                        <div class="input-group">
                            <input type="password" id="sandi_baru_confirmation" name="sandi_baru_confirmation" autocomplete="new-password"
                                   class="form-control @error('sandi_baru') is-invalid @enderror">
                            <button type="button" class="input-group__btn" data-toggle-password="#sandi_baru_confirmation" aria-label="Tampilkan kata sandi"><i data-lucide="eye"></i></button>
                        </div>
                    </div>
                </div>
                @error('sandi_baru') <p class="form-error">{{ $message }}</p> @enderror
            </section>

            <x-pill-button icon="save" loading-text="Menyimpan...">Simpan Perubahan</x-pill-button>
        </form>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="profil-logout"
          data-confirm="Anda akan keluar dari aplikasi." data-confirm-title="Keluar akun?"
          data-confirm-button="Ya, keluar" data-confirm-variant="danger">
        @csrf
        <x-pill-button variant="danger-soft" icon="log-out">Keluar Akun (Logout)</x-pill-button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/profil.js') }}?v={{ filemtime(public_path('js/modules/profil.js')) }}"></script>
@endpush