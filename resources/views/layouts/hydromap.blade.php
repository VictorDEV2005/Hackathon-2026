<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123b59">
    <title>@yield('title') · HydroMap</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell">
    @php
        $currentPage = $page ?? [
            'slug' => request()->routeIs('reservoirs.*') ? 'instalaciones' : 'dashboard',
            'title' => trim($__env->yieldContent('title')),
            'category' => 'Gestión hídrica',
            'historical' => false,
        ];
        $navigation = config('hydromap.navigation');
    @endphp

    <aside class="sidebar" id="primary-navigation">
        <a class="brand" href="{{ route('prototype.show', 'dashboard') }}" aria-label="HydroMap, ir al dashboard">
            <span class="brand-symbol" aria-hidden="true"><i></i><i></i><i></i></span>
            <span>Hydro<span>Map</span></span>
        </a>
        <div class="workspace-label">ESPACIO DE TRABAJO</div>
        <nav class="sidebar-nav" aria-label="Navegación principal">
            @foreach ($navigation as $group)
                <div class="nav-group">
                    <p class="nav-heading">{{ $group['label'] }}</p>
                    @foreach ($group['items'] as $item)
                        <a class="nav-link" href="{{ route('prototype.show', $item['slug']) }}"
                            @if ($currentPage['slug'] === $item['slug']) aria-current="page" @endif>
                            <span class="nav-mark" aria-hidden="true"></span>
                            <span>{{ $item['label'] }}</span>
                            @if ($item['slug'] === 'alertas')
                                <span class="nav-count" aria-label="2 alertas nuevas">2</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="sidebar-footer">
            <span class="demo-indicator" aria-hidden="true"></span>
            <span>Entorno de demostración</span>
        </div>
    </aside>

    <main class="workspace">
        <header class="topbar">
            <div class="topbar-context">
                <button class="icon-button sidebar-toggle" type="button" aria-label="Contraer navegación" aria-controls="primary-navigation" aria-expanded="true" data-sidebar-toggle>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <nav class="breadcrumbs" aria-label="Ruta de navegación">
                    <a href="{{ route('prototype.show', 'dashboard') }}">{{ config('hydromap.company') }}</a>
                    <span aria-hidden="true">/</span>
                    <span>{{ $currentPage['category'] }}</span>
                    <span aria-hidden="true">/</span>
                    <span class="breadcrumb-current" aria-current="page">{{ $currentPage['title'] }}</span>
                </nav>
            </div>

            <div class="topbar-controls">
                <label class="sr-only" for="installation-selector">Instalación autorizada</label>
                <select class="context-select installation-select" id="installation-selector" name="installation" data-context-selector>
                    @foreach (config('hydromap.installations') as $value => $label)
                        <option value="{{ $value }}" @selected($value === 'company')>{{ $label }}</option>
                    @endforeach
                </select>

                @if ($currentPage['historical'])
                    <label class="sr-only" for="period-selector">Periodo histórico</label>
                    <select class="context-select period-select" id="period-selector" name="period" data-context-selector>
                        @foreach (config('hydromap.periods') as $value => $label)
                            <option value="{{ $value }}" @selected($value === 'current-month')>{{ $label }}</option>
                        @endforeach
                    </select>
                @endif

                <div class="notification-wrap">
                    <button class="icon-button notification-toggle" type="button" aria-label="Abrir notificaciones, 2 sin leer" aria-controls="notification-panel" aria-expanded="false" data-notification-toggle>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                        <span class="notification-badge" data-notification-count>2</span>
                    </button>
                    <section class="notification-panel" id="notification-panel" aria-label="Centro de notificaciones" hidden>
                        <div class="notification-heading">
                            <div>
                                <strong>Notificaciones</strong>
                                <span>Actividad reciente</span>
                            </div>
                            <button class="text-button" type="button" data-mark-read>Marcar leídas</button>
                        </div>
                        <a class="notification-item unread" href="{{ route('prototype.show', 'alertas') }}">
                            <span class="notification-bullet alert-bullet" aria-hidden="true"></span>
                            <span><strong>Consumo inusual</strong><small>Planta Querétaro · hace 18 min</small></span>
                        </a>
                        <a class="notification-item unread" href="{{ route('prototype.show', 'aguas-residuales') }}">
                            <span class="notification-bullet schedule-bullet" aria-hidden="true"></span>
                            <span><strong>Muestreo próximo</strong><small>Descarga norte · hace 1 h</small></span>
                        </a>
                        <a class="all-notifications" href="{{ route('prototype.show', 'alertas') }}">Ir al centro de alertas <span aria-hidden="true">→</span></a>
                    </section>
                </div>

                <div class="topbar-divider" aria-hidden="true"></div>
                <button class="profile-button" type="button" aria-label="Perfil de demostración: Andrea López">
                    <span class="avatar" aria-hidden="true">AL</span>
                    <span class="profile-copy"><strong>Andrea López</strong><small>Administración</small></span>
                    <span class="chevron" aria-hidden="true">⌄</span>
                </button>
            </div>
        </header>

        <div class="context-notice" role="status" aria-live="polite" data-context-notice>
            El contexto seleccionado es solo visual; se muestran datos ficticios.
        </div>

        <div class="content">
            @yield('content')
        </div>
    </main>
    <div class="sr-only" aria-live="polite" data-demo-announcer></div>
</body>
</html>
