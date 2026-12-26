<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KaryawanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Nomor urut untuk menghasilkan nomor WhatsApp unik.
     */
    private int $nomorUrut = 0;

    /**
     * Membuat akun untuk pengujian.
     */
    private function buatUser(
        string $username,
        string $divisi = 'owner'
    ): User {

        // Setiap akun mendapatkan nomor WhatsApp berbeda.
        $this->nomorUrut++;

        $nomorWhatsApp = '0812345'.str_pad(
            (string) $this->nomorUrut,
            5,
            '0',
            STR_PAD_LEFT
        );

        return User::create([
            'nama_lengkap' => 'Pengguna '.$username,
            'username' => $username,
            'password' => Hash::make('Password123!'),
            'no_whatsapp' => $nomorWhatsApp,
            'divisi' => $divisi,
            'jabatan' => ucfirst($divisi),
            'status_aktif' => true,
        ]);
    }

    /**
     * Owner dapat melihat daftar karyawan.
     */
    public function test_owner_bisa_melihat_daftar_karyawan(): void
    {
        $owner = $this->buatUser('owner_test');

        $this->actingAs($owner)
            ->get(route('owner.karyawan.index'))
            ->assertOk()
            ->assertSee('Kelola Karyawan');
    }

    /**
     * Owner dapat menambahkan karyawan.
     */
    public function test_owner_bisa_menambah_karyawan(): void
    {
        $owner = $this->buatUser('owner_test');

        $this->actingAs($owner)
            ->post(route('owner.karyawan.store'), [
                'nama_lengkap' => 'Karyawan Baru',
                'username' => 'karyawan_baru',
                'no_whatsapp' => '081234567891',
                'divisi' => 'farm',
                'jabatan' => 'Petugas Kumbung',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('owner.karyawan.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'karyawan_baru',
            'divisi' => 'farm',
        ]);
    }

    /**
     * Owner dapat mengedit karyawan.
     */
    public function test_owner_bisa_mengedit_karyawan(): void
    {
        $owner = $this->buatUser('owner_test');
        $farm = $this->buatUser('farm_test', 'farm');

        $this->actingAs($owner)
            ->put(route('owner.karyawan.update', $farm), [
                'nama_lengkap' => 'Petugas Farm Baru',
                'username' => 'farm_test',
                'no_whatsapp' => '081234567892',
                'divisi' => 'farm',
                'jabatan' => 'Petugas Produksi',
            ])
            ->assertRedirect(route('owner.karyawan.index'));

        $this->assertDatabaseHas('users', [
            'id' => $farm->id,
            'jabatan' => 'Petugas Produksi',
        ]);
    }

    /**
     * Owner dapat menonaktifkan akun.
     */
    public function test_owner_bisa_menonaktifkan_karyawan(): void
    {
        $owner = $this->buatUser('owner_test');
        $farm = $this->buatUser('farm_test', 'farm');

        $this->actingAs($owner)
            ->patch(route('owner.karyawan.status', $farm))
            ->assertRedirect(route('owner.karyawan.index'));

        $this->assertDatabaseHas('users', [
            'id' => $farm->id,
            'status_aktif' => false,
        ]);
    }

    /**
     * Owner dapat mengaktifkan kembali akun.
     */
    public function test_owner_bisa_mengaktifkan_karyawan(): void
    {
        $owner = $this->buatUser('owner_test');
        $farm = $this->buatUser('farm_test', 'farm');

        $farm->update([
            'status_aktif' => false,
        ]);

        $this->actingAs($owner)
            ->patch(route('owner.karyawan.status', $farm))
            ->assertRedirect(route('owner.karyawan.index'));

        $this->assertDatabaseHas('users', [
            'id' => $farm->id,
            'status_aktif' => true,
        ]);
    }

    /**
     * Owner dapat mereset password.
     */
    public function test_owner_bisa_reset_password_karyawan(): void
    {
        $owner = $this->buatUser('owner_test');
        $farm = $this->buatUser('farm_test', 'farm');

        $passwordLama = $farm->password;

        $response = $this->actingAs($owner)
            ->post(route('owner.karyawan.reset-password', $farm));

        $response->assertRedirect(
            route('owner.karyawan.index')
        );

        $farm->refresh();

        $this->assertNotEquals(
            $passwordLama,
            $farm->password
        );

        $passwordBaru = session('password_baru');

        $this->assertNotEmpty($passwordBaru);

        $this->assertTrue(
            Hash::check($passwordBaru, $farm->password)
        );
    }

    /**
     * Farm tidak boleh mengakses halaman Owner.
     */
    public function test_farm_tidak_bisa_mengakses_kelola_karyawan(): void
    {
        $farm = $this->buatUser('farm_test', 'farm');

        $this->actingAs($farm)
            ->get(route('owner.karyawan.index'))
            ->assertForbidden();
    }

    /**
     * Office tidak boleh mengakses halaman Owner.
     */
    public function test_office_tidak_bisa_mengakses_kelola_karyawan(): void
    {
        $office = $this->buatUser('office_test', 'office');

        $this->actingAs($office)
            ->get(route('owner.karyawan.index'))
            ->assertForbidden();
    }

    /**
     * Username tidak boleh duplikat.
     */
    public function test_username_karyawan_tidak_boleh_duplikat(): void
    {
        $owner = $this->buatUser('owner_test');

        $this->buatUser('username_sama', 'farm');

        $this->actingAs($owner)
            ->post(route('owner.karyawan.store'), [
                'nama_lengkap' => 'Karyawan Duplikat',
                'username' => 'username_sama',
                'no_whatsapp' => '081234567893',
                'divisi' => 'office',
                'jabatan' => 'Staf Office',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('username');
    }
}