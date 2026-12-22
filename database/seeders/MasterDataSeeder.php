<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Kumbung;
use App\Models\SopPerawatan;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // ===== Kumbung 01–09 =====
        for ($i = 1; $i <= 9; $i++) {
            Kumbung::updateOrCreate(
                ['nama_kumbung' => sprintf('Kumbung %02d', $i)],
                [
                    'tanggal_mulai_siklus' => today()->subDays(14 + $i),
                    'status' => 'Aktif'
                ]
            );
        }

        // ===== 5 bahan baku =====
        // ------------------------------------------------------------------
        // ANGKA SEMENTARA – BELUM DIKONFIRMASI PEMILIK USAHA
        // ------------------------------------------------------------------
        // stok awal, batas_minimum, dan takaran_per_baglog di bawah ini hanya
        // PERKIRAAN untuk pengujian, BUKAN SOP resmi Agro Jamur Pabuaran.
        // TODO: konfirmasi takaran per baglog ke pemilik usaha, lalu perbarui
        //       angka di seeder ini ATAU ubah lewat aplikasi oleh Owner.
        // ------------------------------------------------------------------
        $bahan = [
            // nama, satuan, stok awal, batas minimum, takaran per baglog
            ['Serbuk Kayu',       'Kg',    500, 100, 0.80],
            ['Bekatul',           'Kg',    150,  30, 0.15],
            ['Kapur Pertanian',   'Kg',     40,  10, 0.02],
            ['Bibit Jamur F2',    'Botol',  60,  15, 0.05],
            ['Plastik Baglog PP', 'Pak',    12,   5, 0.01],
        ];

        foreach ($bahan as [$nama, $satuan, $stok, $min, $takaran]) {
            Bahan::updateOrCreate(['nama_bahan' => $nama], [
                'satuan' => $satuan,
                'stok_saat_ini' => $stok,
                'batas_minimum' => $min,
                'takaran_per_baglog' => $takaran,
            ]);
        }

        // ===== 4 SOP perawatan kumbung =====
        $sop = [
            ['Penyiraman Kabut', 'Misting lantai & dinding kumbung', '10:00 & 16:00'],
            ['Sirkulasi Udara', 'Buka jendela ventilasi 30 menit', 'Pagi hari'],
            ['Sterilisasi Jamur Liar & Hama', 'Cek kontaminasi spora hijau', 'Setiap hari'],
            ['Pengaturan Cahaya Teduh', 'Pencahayaan difus 15%', 'Siang hari'],
        ];

        foreach ($sop as [$nama, $deskripsi, $jadwal]) {
            SopPerawatan::updateOrCreate(['nama_sop' => $nama], [
                'deskripsi' => $deskripsi,
                'jadwal' => $jadwal,
            ]);
        }
    }
}