    {{-- Layout halaman error bergaya aplikasi. --}}
{{-- Tidak memakai session atau database. --}}

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1, viewport-fit=cover">

    <meta name="theme-color" content="#164A28">

    <title>{{ $kode }} – {{ $judul }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Source+Sans+3:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body class="auth-body">

    <div class="auth-wrap">

        <main class="auth-main">

            <div class="auth-card">

                <img class="auth-brand__logo"
                     src="{{ logo_url() }}"
                     alt="Logo Oyster">

                <div>
                    <p class="error-code">{{ $kode }}</p>

                    <h1 class="auth-brand__title">
                        {{ $judul }}
                    </h1>

                    <p class="auth-brand__subtitle">
                        {{ $pesan }}
                    </p>
                </div>

                <div class="auth-panel">

                    <a href="{{ url('/') }}"
                       class="btn btn--primary btn--block">
                        <span>Kembali ke Beranda</span>
                    </a>

                    <a href="javascript:history.back()"
                       class="btn btn--ghost btn--block">
                        <span>Halaman Sebelumnya</span>
                    </a>

                </div>

                <p class="auth-footer">
                    Kebun Jamur Tiram Pabuaran, Purwokerto
                </p>

            </div>

        </main>

    </div>

</body>
</html>