<meta charset="utf-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1, viewport-fit=cover">

<meta name="csrf-token" content="{{ csrf_token() }}">

<meta name="theme-color" content="#164A28">

<title>
    @hasSection('title')
        @yield('title') –
    @endif
    {{ config('agro.nama_usaha') }}
</title>

<link rel="icon" href="{{ logo_url() }}">

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect"
      href="https://fonts.gstatic.com"
      crossorigin>

<link
    href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Source+Sans+3:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&display=swap"
    rel="stylesheet"
>

<link rel="stylesheet"
      href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">

@stack('styles')