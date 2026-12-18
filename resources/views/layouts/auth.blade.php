<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>

<body class="auth-body @yield('body_class')">

    @php
        $adaAside = trim($__env->yieldContent('aside')) !== '';
    @endphp

    <div class="auth-wrap{{ $adaAside ? ' auth-wrap--split' : '' }}">

        @if ($adaAside)
            <aside class="auth-side">
                @yield('aside')
            </aside>
        @endif

        <main class="auth-main">
            <div class="auth-card">
                @yield('content')
            </div>
        </main>

    </div>

    @include('layouts.partials.scripts')

</body>
</html>