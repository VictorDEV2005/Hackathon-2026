<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · HydroMap</title>
    <link rel="stylesheet" href="{{ asset('css/hydromap.css') }}">
</head>
<body>
    <aside class="sidebar">
        <a class="brand" href="{{ route('reservoirs.index') }}"><span aria-hidden="true"></span>HydroMap</a>
        <nav aria-label="Navegación principal">
            <a href="{{ route('reservoirs.index') }}" @if(request()->routeIs('reservoirs.index')) aria-current="page" @endif>Gestión de presas</a>
        </nav>
    </aside>
    <main class="workspace">
        <header class="topbar">Monitoreo ambiental <span>Datos de demostración</span></header>
        <div class="content">@yield('content')</div>
    </main>
</body>
</html>
