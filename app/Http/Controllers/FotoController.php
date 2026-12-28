<?php

namespace App\Http\Controllers;

use App\Models\FotoUnggahan;
use Illuminate\Http\Response;

class FotoController extends Controller
{
    /** Tampilkan foto yang tersimpan di database. */
    public function show(string $folder, string $nama): Response
    {
        $foto = FotoUnggahan::where('path', $folder.'/'.$nama)->firstOrFail();

        return response(base64_decode($foto->isi), 200, [
            'Content-Type'           => $foto->tipe,
            'Cache-Control'          => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
