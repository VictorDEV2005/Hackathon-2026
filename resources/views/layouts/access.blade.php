<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · HidroMap</title>
    <link rel="icon" type="image/png" href="{{ asset('images/hydromap-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="access-page">
    <div class="access-shell">
        <aside class="access-brand">
            <div class="access-brand-logo">
                <img src="{{ asset('images/hydromap-logo.png') }}" alt="" width="578" height="432">
                <strong>HidroMap</strong>
            </div>
            <p>Gestiona el agua,<br>protege el futuro.</p>
        </aside>
        <main class="access-content">
            @yield('content')
        </main>
    </div>
</body>
</html>
