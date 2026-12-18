<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun demo tiga role. Kata sandi: Password123!
     * Nama dibuat netral (bukan nama asli responden).
     */
    public function run(): void
    {
        $owner = User::updateOrCreate(['username' => 'owner'], [
            'nama_lengkap' => 'Pemilik Usaha',
            'password' => 'Password123!',
            'no_whatsapp' => '081200000000',
            'divisi' => 'owner',
            'jabatan' => 'Pemilik Usaha',
            'status_aktif' => true,
        ]);

        User::updateOrCreate(['username' => 'farm'], [
            'didaftarkan_oleh' => $owner->id,
            'nama_lengkap' => 'Petugas Farm',
            'password' => 'Password123!',
            'no_whatsapp' => '081200000011',
            'divisi' => 'farm',
            'jabatan' => 'Pekerja Kumbung',
            'status_aktif' => true,
        ]);

        User::updateOrCreate(['username' => 'office'], [
            'didaftarkan_oleh' => $owner->id,
            'nama_lengkap' => 'Staf Office',
            'password' => 'Password123!',
            'no_whatsapp' => '081200000022',
            'divisi' => 'office',
            'jabatan' => 'Pekerja Office',
            'status_aktif' => true,
        ]);
    }
}