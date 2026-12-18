<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * Entitas PENGGUNA (ERD Final v4).
 * Role disimpan di kolom `divisi` (owner / farm / office).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    /**
     * Kolom yang boleh diisi massal.
     * `divisi` sengaja ikut di sini untuk form Kelola Karyawan (Owner),
     * tetapi form Profil WAJIB memakai validated() tanpa `divisi`.
     */
    protected $fillable = [
        'didaftarkan_oleh',
        'nama_lengkap',
        'username',
        'password',
        'no_whatsapp',
        'divisi',
        'jabatan',
        'foto_profil',
        'status_aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status_aktif' => 'boolean',
        ];
    }

    // ===== Helper role =====

    public function isOwner(): bool
    {
        return $this->divisi === 'owner';
    }

    public function isFarm(): bool
    {
        return $this->divisi === 'farm';
    }

    public function isOffice(): bool
    {
        return $this->divisi === 'office';
    }

    /**
     * Label singkat role: Owner / Farm / Office
     */
    public function labelRole(): string
    {
        return config(
            'agro.divisi.'.$this->divisi,
            ucfirst($this->divisi)
        );
    }

    /**
     * Teks divisi terkunci.
     * Contoh: "Bagian Farm - Kumbung Jamur"
     */
    public function labelDivisi(): string
    {
        return match ($this->divisi) {
            'owner' => 'Owner - Kumbung Jamur',
            'farm' => 'Bagian Farm - Kumbung Jamur',
            'office' => 'Bagian Office - Kumbung Jamur',
            default => '-',
        };
    }

    /**
     * Route beranda setelah login sesuai role.
     */
    public function homeRoute(): string
    {
        return match ($this->divisi) {
            'owner' => 'owner.dashboard',
            'farm' => 'farm.panen',
            'office' => 'office.stok',
        };
    }

    /**
     * Inisial nama untuk avatar teks.
     * Contoh: "Siti Aminah" menjadi "SA".
     */
    public function inisial(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama_lengkap));

        $huruf = mb_substr($kata[0] ?? '', 0, 1)
            .mb_substr($kata[1] ?? '', 0, 1);

        return mb_strtoupper($huruf ?: '?');
    }

    /**
     * Nama depan untuk chip header.
     */
    public function namaDepan(): string
    {
        return explode(' ', trim($this->nama_lengkap))[0];
    }

    /**
     * URL foto profil pengguna.
     */
    public function fotoUrl(): string
    {
        return $this->foto_profil
            ? Storage::url($this->foto_profil)
            : avatar_default_url();
    }

    /**
     * True jika pengguna sudah memiliki catatan di tabel lain.
     * Dipakai CRUD Karyawan:
     * karyawan dengan riwayat tidak boleh dihapus permanen.
     */
    public function hasRiwayat(): bool
    {
        return $this->produksiHarian()->exists()
            || $this->pengecekanKumbung()->exists()
            || $this->checklistPerawatan()->exists()
            || $this->sesiKukusan()->exists()
            || $this->pesanan()->exists()
            || $this->retur()->exists()
            || $this->bahanMasuk()->exists()
            || $this->pemakaianBahan()->exists()
            || $this->transaksiKas()->exists()
            || $this->karyawanDidaftarkan()->exists();
    }

    // ===== Relasi =====

    public function pendaftar(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'didaftarkan_oleh'
        );
    }

    public function karyawanDidaftarkan(): HasMany
    {
        return $this->hasMany(
            User::class,
            'didaftarkan_oleh'
        );
    }

    public function pengecekanKumbung(): HasMany
    {
        return $this->hasMany(
            PengecekanKumbung::class,
            'id_pengguna'
        );
    }

    public function sesiKukusan(): HasMany
    {
        return $this->hasMany(
            SesiKukusan::class,
            'id_pengguna'
        );
    }

    public function checklistPerawatan(): HasMany
    {
        return $this->hasMany(
            ChecklistPerawatan::class,
            'id_pengguna'
        );
    }

    public function produksiHarian(): HasMany
    {
        return $this->hasMany(
            ProduksiHarian::class,
            'id_pengguna'
        );
    }

    public function pemakaianBahan(): HasMany
    {
        return $this->hasMany(
            PemakaianBahan::class,
            'id_pengguna'
        );
    }

    public function bahanMasuk(): HasMany
    {
        return $this->hasMany(
            BahanMasuk::class,
            'id_pengguna'
        );
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(
            Pesanan::class,
            'id_pengguna'
        );
    }

    public function retur(): HasMany
    {
        return $this->hasMany(
            Retur::class,
            'id_pengguna'
        );
    }

    public function transaksiKas(): HasMany
    {
        return $this->hasMany(
            TransaksiKas::class,
            'id_pengguna'
        );
    }

    // ===== Scope =====

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }
}