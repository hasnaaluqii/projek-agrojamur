<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Usaha Agro Jamur Pabuaran
|--------------------------------------------------------------------------
| Data di bawah ini sengaja TIDAK disimpan di database.
| Nilai yang dapat berbeda per lingkungan dibaca dari file .env.
*/

return [

    // ===== Identitas usaha =====

    'nama_usaha' => env('AGRO_NAMA_USAHA', 'Agro Jamur Pabuaran'),

    'tagline' => 'Sistem Kelola Kebun Jamur Tiram',

    'versi' => 'v2.4',

    'alamat' => env(
        'AGRO_ALAMAT',
        'Pabuaran, Purwokerto Utara, Kabupaten Banyumas, Jawa Tengah'
    ),

    'lokasi_singkat' => 'Pabuaran, Purwokerto Utara',

    'nama_unit' => env('AGRO_NAMA_UNIT', 'Unit Pabuaran'),

    // ===== Harga awal jamur per Kg =====

    'harga_jamur_per_kg' => (int) env(
        'AGRO_HARGA_JAMUR_PER_KG',
        15000
    ),

    // ===== Batas SOP kumbung =====

    'suhu_min' => 24,
    'suhu_max' => 28,

    'kelembapan_min' => 80,
    'kelembapan_max' => 90,

    // ===== Timer sterilisasi =====

    'durasi_kukusan_menit' => 480,

    // ===== Sesi checklist perawatan =====

    'sesi_perawatan' => [

        1 => [
            'label' => 'Sesi 1 (pagi)',
            'mulai' => env('AGRO_SESI1_MULAI', '06:00'),
        ],

        2 => [
            'label' => 'Sesi 2 (sore)',
            'mulai' => env('AGRO_SESI2_MULAI', '15:00'),
        ],

    ],

    // ===== Nomor WhatsApp =====

    'wa_owner' => env('AGRO_WA_OWNER', '6281200000000'),

    'wa_supplier' => env('AGRO_WA_SUPPLIER', '6281200000001'),

    // ===== Kategori transaksi kas =====

    'kategori_pengeluaran' => [

        'Beli Bahan' => [
            'label' => 'Beli Bahan',
            'icon' => 'package',
        ],

        'Listrik Kumbung' => [
            'label' => 'Listrik Kumbung',
            'icon' => 'zap',
        ],

        'Gas & Kayu' => [
            'label' => 'Gas & Kayu',
            'icon' => 'flame',
        ],

        'Ongkir & Bensin' => [
            'label' => 'Ongkir & Bensin',
            'icon' => 'truck',
        ],

        'Lainnya' => [
            'label' => 'Lainnya',
            'icon' => 'ellipsis',
        ],

    ],

    'kategori_pemasukan' => [

        'Penjualan' => [
            'label' => 'Penjualan',
            'icon' => 'shopping-bag',
        ],

    ],

    // ===== Pilihan Divisi =====

    'divisi' => [
        'owner' => 'Owner',
        'farm' => 'Farm',
        'office' => 'Office',
    ],

    // ===== Jabatan =====

    'jabatan' => [

        'owner' => [
            'Pemilik Usaha',
        ],

        'farm' => [
            'Pekerja Kumbung',
            'Pengawas Kumbung',
            'Petugas Baglog',
        ],

        'office' => [
            'Pekerja Office',
            'Admin Gudang',
            'Admin Keuangan',
            'Admin Pesanan',
        ],

    ],

    'metode_kirim' => [
        'Ambil Sendiri',
        'Gojek Grab',
        'Kirim Paket',
    ],

    // ===== Menu Navigasi =====

    'menu' => [

        'farm' => [

            [
                'label' => 'Baglog & Panen',
                'icon' => 'sprout',
                'route' => 'farm.panen',
                'active' => ['farm.panen*', 'farm.produksi.*'],
            ],

            [
                'label' => 'Suhu & Siram',
                'icon' => 'thermometer',
                'route' => 'farm.suhu',
                'active' => [
                    'farm.suhu*',
                    'farm.pengecekan.*',
                    'farm.kukusan.*',
                ],
            ],

            [
                'label' => 'Perawatan',
                'icon' => 'clipboard-check',
                'route' => 'farm.perawatan',
                'active' => ['farm.perawatan*'],
            ],

        ],

        'office' => [

            [
                'label' => 'Stok Gudang',
                'icon' => 'warehouse',
                'route' => 'office.stok',
                'active' => ['office.stok*', 'office.bahan.*'],
            ],

            [
                'label' => 'Pesanan & Retur',
                'icon' => 'shopping-cart',
                'route' => 'office.pesanan',
                'active' => [
                    'office.pesanan*',
                    'office.retur.*',
                ],
            ],

            [
                'label' => 'Uang Keluar',
                'icon' => 'wallet',
                'route' => 'office.kas',
                'active' => ['office.kas*'],
            ],

        ],

        'owner' => [

            [
                'label' => 'Untung',
                'icon' => 'trending-up',
                'route' => 'owner.dashboard',
                'active' => [
                    'owner.dashboard*',
                    'owner.laporan.*',
                ],
            ],

            [
                'label' => 'Pantau Farm',
                'icon' => 'sprout',
                'route' => 'owner.farm',
                'active' => ['owner.farm*'],
            ],

            [
                'label' => 'Pantau Office',
                'icon' => 'building-2',
                'route' => 'owner.kantor',
                'active' => ['owner.kantor*'],
            ],

        ],

    ],

    // ===== Menu tambahan Owner =====

    'menu_owner_tambahan' => [

        [
            'label' => 'Kelola Karyawan',
            'icon' => 'users',
            'route' => 'owner.karyawan.index',
            'active' => ['owner.karyawan.*'],
        ],

        [
            'label' => 'Modul Farm',
            'icon' => 'tractor',
            'route' => 'farm.panen',
            'active' => ['farm.*'],
        ],

        [
            'label' => 'Modul Office',
            'icon' => 'briefcase',
            'route' => 'office.stok',
            'active' => ['office.*'],
        ],

    ],

];