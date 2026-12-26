# Agro Jamur Pabuaran

Sistem pencatatan operasional kebun jamur tiram Agro Jamur Pabuaran, Purwokerto. Website ini dipakai untuk mencatat produksi baglog dan panen, pengecekan kumbung, stok bahan, pesanan, dan kas, lalu merangkumnya untuk pemilik usaha.

Tugas Besar mata kuliah Pemrograman Web, S1 Sistem Informasi, Telkom University Purwokerto.

## Anggota dan Pembagian Fitur

| No | Nama | Fitur |
|---|---|---|
| 1 | Pradita Murti | Fondasi aplikasi, login, hak akses, Kelola Karyawan |
| 2 | Naufal Hanif Effendi | Produksi Harian, Retur, Pantau Farm |
| 3 | Hasna Luqyana | Pengecekan Kumbung, Timer Kukusan, Checklist Perawatan, Profil |
| 4 | Aneira Najla Mutia | Pesanan, Laporan Bulanan (PDF dan cetak), Pantau Office |
| 5 | Ahmad Wildan Hariry | Transaksi Kas, Stok Gudang, Dashboard Untung |

## Hak Akses

| Peran | Yang bisa diakses |
|---|---|
| Owner | Semua fitur, termasuk dashboard, laporan, dan kelola karyawan |
| Farm | Produksi, pengecekan kumbung, timer kukusan, perawatan |
| Office | Stok gudang, pesanan, retur, uang keluar |

## Keterkaitan Antar Fitur

- Produksi baglog baru memotong stok bahan secara otomatis.
- Pesanan yang lunas tercatat sebagai kas masuk.
- Pembelian bahan bisa langsung tercatat sebagai kas keluar.
- Retur jamur terhubung ke data pesanan.
- Dashboard, Pantau Farm, Pantau Office, dan laporan membaca data dari semua fitur.

## Teknologi

- PHP 8.3 dan Laravel 13
- MySQL
- Blade, CSS, dan JavaScript
- Chart.js, SweetAlert2, dan DomPDF

## Cara Menjalankan

```bash
git clone https://github.com/hasnaaluqii/projek-agrojamur.git
cd projek-agrojamur
composer install
copy .env.example .env
php artisan key:generate
```

Buat database MySQL bernama `agro_jamur_pabuaran`, sesuaikan pengaturan `DB_` di file `.env`, lalu jalankan:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000`. Di macOS atau Linux, ganti `copy` dengan `cp`.

Akun awal dengan username `owner`, `farm`, dan `office` dibuat oleh `database/seeders/UserSeeder.php`.

## REST API

Semua endpoint memakai metode GET dan mengembalikan JSON. Login dulu lewat website sebelum mengaksesnya.

| Endpoint | Peran |
|---|---|
| `/api/karyawan` dan `/api/karyawan/{id}` | Owner |
| `/api/produksi` dan `/api/produksi/{id}` | Farm, Owner |
| `/api/pengecekan` dan `/api/pengecekan/{id}` | Farm, Owner |
| `/api/pesanan` dan `/api/pesanan/{id}` | Office, Owner |
| `/api/transaksi-kas` dan `/api/transaksi-kas/{id}` | Office (hanya uang keluar), Owner |

Kode status yang dipakai: 200 berhasil, 401 belum login, 403 peran tidak sesuai, 404 data tidak ditemukan.

## Alur Git

- `main`: versi final
- `develop`: penggabungan fitur
- `feature/...`: branch fitur tiap anggota, digabung lewat Pull Request