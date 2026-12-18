<?php

/*
|--------------------------------------------------------------------------
| Helper format Indonesia
|--------------------------------------------------------------------------
| Digunakan semua anggota di Blade dan PDF.
*/

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('angka')) {

    function angka(float|int|string|null $nilai, int $desimal = 2): string
    {
        $n = (float) $nilai;

        $tampil = (round($n) == $n) ? 0 : $desimal;

        $hasil = number_format($n, $tampil, ',', '.');

        return $tampil > 0
            ? rtrim(rtrim($hasil, '0'), ',')
            : $hasil;
    }
}

if (! function_exists('rupiah')) {

    function rupiah(float|int|string|null $nilai): string
    {
        $n = (float) $nilai;

        return ($n < 0 ? '- ' : '')
            .'Rp '.number_format(abs($n), 0, ',', '.');
    }
}

if (! function_exists('rupiah_singkat')) {

    function rupiah_singkat(float|int|string|null $nilai): string
    {
        $n = (float) $nilai;

        $abs = abs($n);

        $tanda = $n < 0 ? '- ' : '';

        return match (true) {

            $abs >= 1_000_000_000 =>
                $tanda.'Rp '.angka($abs / 1_000_000_000, 1).' M',

            $abs >= 1_000_000 =>
                $tanda.'Rp '.angka($abs / 1_000_000, 1).' Jt',

            $abs >= 1_000 =>
                $tanda.'Rp '.angka($abs / 1_000, 1).' Rb',

            default => rupiah($n),
        };
    }
}

if (! function_exists('tanggal_id')) {

    function tanggal_id(
        CarbonInterface|string|null $tanggal,
        bool $panjang = false
    ): string {

        if (! $tanggal) {
            return '-';
        }

        $c = $tanggal instanceof CarbonInterface
            ? $tanggal
            : Carbon::parse($tanggal);

        return $c->locale('id')->translatedFormat(
            $panjang ? 'j F Y' : 'j M Y'
        );
    }
}

if (! function_exists('waktu_id')) {

    function waktu_id(CarbonInterface|string|null $waktu): string
    {
        if (! $waktu) {
            return '-';
        }

        $c = $waktu instanceof CarbonInterface
            ? $waktu
            : Carbon::parse($waktu);

        return tanggal_id($c).', '.$c->format('H:i').' WIB';
    }
}

if (! function_exists('jam_id')) {

    function jam_id(CarbonInterface|string|null $waktu): string
    {
        if (! $waktu) {
            return '-';
        }

        $c = $waktu instanceof CarbonInterface
            ? $waktu
            : Carbon::parse($waktu);

        return $c->format('H:i').' WIB';
    }
}

if (! function_exists('persen_perubahan')) {

    function persen_perubahan(
        float|int|string|null $baru,
        float|int|string|null $lama
    ): ?float {

        $lama = (float) $lama;

        return $lama == 0.0
            ? null
            : round(((float) $baru - $lama) / $lama * 100, 1);
    }
}

if (! function_exists('gambar_url')) {

    function gambar_url(string $nama): string
    {
        foreach (['png', 'jpg', 'webp', 'svg'] as $ekstensi) {

            $relatif = "images/{$nama}.{$ekstensi}";

            if (is_file(public_path($relatif))) {

                return asset($relatif)
                    .'?v='.filemtime(public_path($relatif));
            }
        }

        return asset("images/{$nama}.png");
    }
}

if (! function_exists('logo_url')) {

    function logo_url(): string
    {
        return gambar_url('logo-oyster');
    }
}

if (! function_exists('avatar_default_url')) {

    function avatar_default_url(): string
    {
        return gambar_url('avatar-default');
    }
}

if (! function_exists('wa_link')) {

    function wa_link(string $nomor, string $pesan = ''): string
    {
        $nomor = preg_replace('/\D/', '', $nomor);

        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        return 'https://wa.me/'.$nomor
            .($pesan !== ''
                ? '?text='.rawurlencode($pesan)
                : '');
    }
}