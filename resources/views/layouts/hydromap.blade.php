<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123b59">
    <title>@yield('title') · HidroMap</title>
    <link rel="icon" type="image/png" href="{{ asset('images/hydromap-logo.png') }}">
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
        $navigationMembership = $context['membership'] ?? $navigationMembership ?? null;
        $environmentalLayout = in_array($currentPage['slug'], ['aguas-residuales', 'cumplimiento', 'laboratorios'], true) || request()->routeIs('login');
        $navIcons = [
            'dashboard' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
            'instalaciones' => 'M3 21h18 M5 21V8l7-5 7 5v13 M9 21v-5h6v5 M9 10h.01 M15 10h.01',
            'consumo' => 'M12 3c4 5 7 8 7 12a7 7 0 0 1-14 0c0-4 3-7 7-12z',
            'medidores' => 'M4 19a8 8 0 1 1 16 0H4z M12 15l4-4 M12 15h.01',
            'aguas-residuales' => 'M3 8c3 0 3-2 6-2s3 2 6 2 3-2 6-2 M3 13c3 0 3-2 6-2s3 2 6 2 3-2 6-2 M3 18c3 0 3-2 6-2s3 2 6 2 3-2 6-2',
            'cumplimiento' => 'M12 22s7-4 7-11V5l-7-3-7 3v6c0 7 7 11 7 11z M9 12l2 2 4-4',
            'alertas' => 'M10 20a2 2 0 0 0 4 0 M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9',
            'incidencias' => 'M8 4H5v17h14V4h-3 M9 2h6v4H9z M8 11h8 M8 16h6',
            'reportes' => 'M6 3h8l4 4v14H6z M14 3v5h4 M9 17v-3 M12 17v-5 M15 17v-2',
            'laboratorios' => 'M9 3h6 M10 3v7l-6 9a1 1 0 0 0 1 2h14a1 1 0 0 0 1-2l-6-9V3 M8 15h8',
            'hydromap-3d' => 'M12 3 3 8v8l9 5 9-5V8z M3 8l9 5 9-5 M12 13v8',
            'usuarios' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M13 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0z M20 21v-2a4 4 0 0 0-3-4 M17 4a3 3 0 0 1 0 6',
            'configuracion' => 'M4 7h16 M4 12h16 M4 17h16 M8 5v4 M15 10v4 M10 15v4',
        ];
    @endphp

    <aside class="sidebar" id="primary-navigation">
        <a class="brand" href="{{ route('prototype.show', 'dashboard') }}" aria-label="HidroMap, ir al dashboard">
            <span class="brand-mark">
                <img src="{{ asset('images/hydromap-logo.png') }}" width="578" height="432" alt="">
            </span>
            <span class="brand-name">Hidro<span>Map</span></span>
        </a>
        <nav class="sidebar-nav" aria-label="Navegación principal">
            @foreach ($navigation as $group)
                @php($items = array_filter($group['items'], fn ($item) => match ($item['slug']) {
                    'hydromap-3d' => (bool) ($plan->includes_3d ?? false),
                    'usuarios', 'configuracion' => $navigationMembership && $waterPolicy->canOpenSection($navigationMembership, $item['slug']),
                    default => true,
                }))
                @continue($items === [])
                <div class="nav-group">
                    <p class="nav-heading">{{ $group['label'] }}</p>
                    @foreach ($items as $item)
                        <a class="nav-link" href="{{ route('prototype.show', ['section' => $item['slug'], ...($context ?? null ? ['installation' => $context['facility'], 'month' => $context['start']->format('Y-m')] : [])]) }}"
                            title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" @if ($currentPage['slug'] === $item['slug']) aria-current="page" @endif>
                            <svg class="nav-mark" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $navIcons[$item['slug']] ?? 'M4 4h16v16H4z' }}"/></svg>
                            <span>{{ $item['label'] }}</span>
                            @if ($item['slug'] === 'alertas' && isset($notifications) && $notifications->isNotEmpty())
                                <span class="nav-count" aria-hidden="true">{{ $notifications->count() }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="sidebar-footer">
            <span class="demo-indicator" aria-hidden="true"></span>
            <span>{{ $context['organization']->name ?? 'HidroMap' }}</span>
        </div>
    </aside>
    <button class="navigation-backdrop" type="button" aria-label="Cerrar navegación" tabindex="-1" data-sidebar-backdrop></button>

    <main class="workspace">
        <header class="topbar">
            <div class="topbar-context">
                <button class="icon-button sidebar-toggle" type="button" aria-label="Contraer navegación" aria-controls="primary-navigation" aria-expanded="true" data-sidebar-toggle>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a class="brand-mark topbar-brand" href="{{ route('prototype.show', 'dashboard') }}" aria-label="HidroMap, ir al dashboard">
                    <img src="{{ asset('images/hydromap-logo.png') }}" width="578" height="432" alt="">
                </a>
                <nav class="breadcrumbs" aria-label="Ruta de navegación">
                    <a href="{{ route('prototype.show', 'dashboard') }}">{{ $context['organization']->name ?? ($environmentalLayout ? 'HidroMap' : config('hydromap.company')) }}</a>
                    <span aria-hidden="true">/</span>
                    <span>{{ $currentPage['category'] }}</span>
                    <span aria-hidden="true">/</span>
                    <span class="breadcrumb-current" aria-current="page">{{ $currentPage['title'] }}</span>
                </nav>
            </div>

            <div class="topbar-controls">
                @isset($context)
                    <form class="water-context" action="{{ route('prototype.show', $currentPage['slug']) }}" method="get" aria-label="Contexto de consulta">
                        <label class="sr-only" for="installation-selector">Instalación autorizada</label>
                        <select class="context-select installation-select" id="installation-selector" name="installation">
                            <option value="company">Todas las instalaciones</option>
                            @foreach ($context['facilities'] as $site)
                                <option value="{{ $site->id }}" @selected((string) $site->id === $context['facility'])>{{ $site->name }}</option>
                            @endforeach
                        </select>
                        @unless ($currentPage['slug'] === 'hydromap-3d')
                            <label class="sr-only" for="period-selector">Periodo histórico</label>
                            <input class="context-select" id="period-selector" name="month" type="month" value="{{ $context['start']->format('Y-m') }}">
                        @endunless
                        <button class="text-button">Aplicar</button>
                    </form>
                    <details class="water-notifications">
                        <summary>Notificaciones ({{ $notifications->count() }})</summary>
                        <div class="panel">
                            @forelse ($notifications as $notification)
                                <p>{{ $notification->title }}</p>
                            @empty <p>Sin alertas abiertas.</p>
                            @endforelse
                            <a class="text-link" href="{{ route('prototype.show', ['section' => 'alertas', 'installation' => $context['facility']]) }}">Ver alertas</a>
                        </div>
                    </details>
                    <span class="profile-copy"><strong>{{ $context['user']->name }}</strong></span>
                    <form action="{{ route('environment.logout') }}" method="post">@csrf <button class="text-button">Cerrar sesión</button></form>
                @else
                <label class="sr-only" for="installation-selector">Instalación autorizada</label>
                <select class="context-select installation-select" id="installation-selector" name="installation" data-context-selector>
                    @foreach ($environmentalLayout ? ['company' => 'Toda la empresa'] : config('hydromap.installations') as $value => $label)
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

                @unless ($environmentalLayout)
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
                @endunless
                @if ($environmentalLayout && auth()->check())
                    <span class="profile-copy"><strong>{{ auth()->user()->name }}</strong></span>
                @endif
                @guest
                    @unless (request()->routeIs('login'))
                        <a class="text-link" href="{{ route('login') }}">Iniciar sesión</a>
                    @endunless
                @endguest
                @endisset
            </div>
        </header>

        <div class="context-notice" role="status" aria-live="polite" data-context-notice>{{ $environmentalLayout || isset($context) ? '' : 'El contexto seleccionado es solo visual; se muestran datos ficticios.' }}</div>

        <div class="content">
            @yield('content')
        </div>
    </main>
    <div class="sr-only" aria-live="polite" data-demo-announcer></div>
</body>
</html>
