<section class="panel">
    <h2>Plan de la empresa</h2>
    <p>{{ $plan?->name ?? 'Sin suscripción vigente registrada' }}</p>
    <p>HidroMap 3D · {{ $plan?->includes_3d ? 'Incluido' : 'Sin acceso en el plan actual' }}</p>
</section>
@if ($role === 'admin' && $context['membership']->facility_scope === 'all')
    <details class="panel"><summary>Información empresarial</summary>
        @include('prototype.water-form', ['operation' => 'organization', 'fields' => [
            ['name', 'Nombre', 'text', $context['organization']->name], ['timezone', 'Zona horaria IANA', 'text', $context['organization']->timezone],
        ]])
    </details>
@endif
@if ($role === 'admin')
    <details class="panel"><summary>Guardar meta mensual</summary>
        @include('prototype.water-form', ['operation' => 'target', 'fields' => [
            ['facility', 'Instalación', 'select', $context['facility'], $facilities], ['month', 'Mes', 'month', $filters['month']], ['value', 'Meta en m³', 'number'],
        ]])
    </details>
    <details class="panel"><summary>Registrar tarifa</summary>
        @include('prototype.water-form', ['operation' => 'rate', 'fields' => [
            ['facility', 'Instalación', 'select', $context['facility'], $facilities], ['from', 'Inicio de vigencia', 'date'], ['until', 'Fin de vigencia (exclusivo)', 'date'],
            ['value', 'Precio por m³', 'number'], ['currency', 'Moneda', 'text', 'MXN'],
        ]])
    </details>
@endif
<div class="config-grid">
    <section class="panel"><h2>Metas por instalación</h2>
        <div class="environment-table-scroll"><table class="data-table">
            <thead><tr><th scope="col">Instalación</th><th scope="col">Periodo</th><th scope="col">Meta</th></tr></thead>
            <tbody>
                @forelse ($targets as $item)
                    <tr><th scope="row">{{ $facilities[$item->facility_id] }}</th><td>{{ substr($item->month_start, 0, 7) }}</td><td>{{ $item->target_m3 }} m³</td></tr>
                @empty <tr><td colspan="3">Sin metas registradas.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
    <section class="panel"><h2>Tarifas por instalación</h2>
        <div class="environment-table-scroll"><table class="data-table">
            <thead><tr><th scope="col">Instalación</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Tarifa por m³</th></tr></thead>
            <tbody>
                @forelse ($rates as $item)
                    <tr><th scope="row">{{ $facilities[$item->facility_id] }}</th><td>{{ $item->effective_from }}</td><td>{{ $item->effective_to ?? 'Vigencia abierta' }}</td><td>{{ $item->amount_per_m3 }} {{ $item->currency }}</td></tr>
                @empty <tr><td colspan="4">Sin tarifas registradas.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
</div>
<section class="panel"><h2>Costo calculado</h2>
    <p>{{ $summary['installation'] }} · {{ $summary['period'] }} · {{ number_format($summary['consumption'], 2) }} m³</p>
    <p>{{ $summary['cost'] === null ? 'No disponible' : '$'.number_format($summary['cost'], 2).' MXN' }}</p>
</section>
