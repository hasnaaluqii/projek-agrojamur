<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Pengunjung yang belum login diarahkan ke halaman login.
     */
    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}