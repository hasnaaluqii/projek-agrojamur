<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>

<body class="role-{{ auth()->user()->divisi }}">

    <x-sidebar />

    <main class="app-main" id="konten">
        <div class="app-container">
            @yield('content')
        </div>
    </main>

    <x-bottom-nav />

    @include('layouts.partials.scripts')

</body>
</html>