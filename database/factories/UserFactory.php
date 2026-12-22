<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Factory PENGGUNA sesuai kolom ERD Final v4 (tanpa name/email).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $divisi = fake()->randomElement(['farm', 'office']);
        $nama = fake()->firstName().' '.fake()->lastName();

        return [
            'didaftarkan_oleh' => null,
            'nama_lengkap' => $nama,
            'username' => Str::slug(explode(' ', $nama)[0], '_')
                .'_'.$divisi.'_'.fake()->unique()->numerify('###'),
            'password' => static::$password ??= Hash::make('Password123!'),
            'no_whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'divisi' => $divisi,
            'jabatan' => fake()->randomElement(config('agro.jabatan.'.$divisi)),
            'foto_profil' => null,
            'status_aktif' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => [
            'divisi' => 'owner',
            'jabatan' => 'Pemilik Usaha',
        ]);
    }

    public function farm(): static
    {
        return $this->state(fn () => [
            'divisi' => 'farm',
            'jabatan' => 'Pekerja Kumbung',
        ]);
    }

    public function office(): static
    {
        return $this->state(fn () => [
            'divisi' => 'office',
            'jabatan' => 'Pekerja Office',
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => [
            'status_aktif' => false,
        ]);
    }
}