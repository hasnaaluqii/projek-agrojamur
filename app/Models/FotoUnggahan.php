<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Isi foto yang diunggah (foto nota dan foto profil).
 * Kolom `path` sama dengan nilai bahan_masuk.foto_nota atau users.foto_profil.
 */
class FotoUnggahan extends Model
{
    protected $table = 'foto_unggahan';

    protected $fillable = [
        'path',
        'tipe',
        'isi',
    ];

    /** Simpan foto ke database, kembalikan path, contoh: nota/namaacak.jpg */
    public static function simpan(UploadedFile $file, string $folder): string
    {
        $path = $folder.'/'.$file->hashName();

        static::create([
            'path' => $path,
            'tipe' => $file->getMimeType(),
            'isi'  => base64_encode($file->getContent()),
        ]);

        return $path;
    }

    /** Hapus foto dari database, dan dari folder storage jika itu foto lama. */
    public static function hapus(?string $path): void
    {
        if (! $path) {
            return;
        }

        static::where('path', $path)->delete();
        Storage::disk('public')->delete($path);
    }
}
