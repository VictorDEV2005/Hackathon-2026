@if ($section === 'alertas')
    <section class="panel"><h2>Filtros de alertas</h2>
        <form action="{{ route('prototype.show', 'alertas') }}" method="get">
            @include('prototype.water-fields', ['fields' => [
                ['installation', '', 'hidden', $filters['installation'] ?? 'company'], ['month', '', 'hidden', $filters['month']],
                ['origin', 'Origen', 'select', request('origin'), ['' => 'Todos'] + $origins->mapWithKeys(fn ($origin) => [$origin => $origin])->all()],
                ['priority', 'Prioridad', 'select', request('priority'), ['' => 'Todas'] + $priorities],
                ['status', 'Estado', 'select', request('status'), ['' => 'Todos'] + $alertStatuses],
            ]])
            <button class="button">Filtrar</button>
        </form>
    </section>
    @forelse ($alerts as $item)
        <section class="panel"><h2>{{ $item->title }}</h2>
            <p>{{ $facilities[$item->facility_id] }} · {{ $priorities[$item->priority] }} · {{ $alertStatuses[$item->status] }} · {{ $item->detected_at }}</p>
            @if ($item->meter_id)
                <a class="text-link" href="{{ route('prototype.show', ['section' => 'medidores', 'meter' => $item->meter_id, 'installation' => $item->facility_id]) }}">Ver historial del medidor</a>
            @elseif ($item->discharge_point_id)
                <a class="text-link" href="{{ route('prototype.show', 'cumplimiento') }}">Ver evaluación ambiental</a>
            @endif
            @if ($canFollow)
                @include('prototype.water-form', ['operation' => 'alert', 'fields' => [
                    ['id', '', 'hidden', $item->id], ['status', 'Estado', 'select', $item->status, $alertStatuses],
                    ['responsible', 'Responsable', 'select', $item->assigned_user_id, $people],
                ]])
                <a class="text-link" href="{{ route('prototype.show', ['section' => 'incidencias', 'alert' => $item->id, 'installation' => $item->facility_id]) }}">Crear incidencia</a>
            @endif
        </section>
    @empty <section class="panel"><p>Sin alertas en este alcance.</p></section>
    @endforelse
@else
    @if ($canFollow)
        <details class="panel" @if (request()->filled('alert')) open @endif><summary>Registrar incidencia</summary>
            @include('prototype.water-form', ['operation' => 'incident', 'fields' => [
                ['facility', 'Instalación', 'select', $context['facility'], $facilities],
                ['alert', 'Alerta vinculada', 'select', request('alert'), ['' => 'Sin alerta'] + $alerts->mapWithKeys(fn ($alert) => [$alert->id => $alert->title])->all()],
                ['title', 'Título', 'text'], ['priority', 'Prioridad', 'select', 'preventive', $priorities],
                ['responsible', 'Responsable', 'select', '', $people], ['due', 'Fecha límite', 'date'], ['description', 'Descripción', 'textarea'],
            ]])
        </details>
    @endif
    <section class="panel"><h2>Kanban de incidencias</h2>
        <div class="water-kanban">
            @foreach ($incidentStatuses as $state => $label)
                <div><h3>{{ $label }}</h3>
                    @forelse ($incidents->where('status', $state) as $item)
                        <p><a class="text-link" href="#incidente-{{ $item->id }}">{{ $item->title }}</a></p>
                    @empty <p>Sin incidencias</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>
    <details class="panel"><summary>Tabla de incidencias</summary>
        <div class="environment-table-scroll"><table>
            <thead><tr><th>Incidencia</th><th>Instalación</th><th>Prioridad</th><th>Estado</th><th>Fecha límite</th></tr></thead>
            <tbody>
                @foreach ($incidents as $item)
                    <tr><td><a class="text-link" href="#incidente-{{ $item->id }}">{{ $item->title }}</a></td>
                        <td>{{ $facilities[$item->facility_id] }}</td><td>{{ $priorities[$item->priority] }}</td>
                        <td>{{ $incidentStatuses[$item->status] }}</td><td>{{ $item->due_at ? substr($item->due_at, 0, 10) : '—' }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </details>
    @foreach ($incidents as $item)
        <section class="panel" id="incidente-{{ $item->id }}">
            <h2>{{ $item->title }}</h2>
            <p>{{ $facilities[$item->facility_id] }} · {{ $incidentStatuses[$item->status] }} · {{ $priorities[$item->priority] }}</p>
            <p>{{ $item->description }} @if ($item->alert_id) · Alerta #{{ $item->alert_id }} @endif @if ($item->due_at) · Fecha límite {{ substr($item->due_at, 0, 10) }} @endif</p>
            @foreach ($events->get($item->id, collect()) as $event)
                <p>{{ $event->actor }} · {{ $event->created_at }} · {{ $event->description }}
                    @if ($event->evidence_path) <a class="text-link" href="{{ route('water.evidence', ['event', $event->id]) }}">Descargar evidencia</a> @endif</p>
            @endforeach
            @if ($item->status !== 'closed' && ($canFollow || ($role === 'maintenance' && (int) $item->assigned_user_id === $context['user']->id)))
                @php($allowed = [$item->status, ...\App\Services\EnvironmentalFollowup::TRANSITIONS[$item->status]])
                @include('prototype.water-form', ['operation' => 'event', 'fields' => [
                    ['incident', '', 'hidden', $item->id],
                    ['status', 'Estado', 'select', $item->status, array_intersect_key($incidentStatuses, array_flip(array_diff($allowed, $canFollow ? [] : ['closed'])))],
                    ['description', 'Acción o motivo del cambio', 'textarea'], ['evidence', 'Evidencia', 'file'],
                ]])
            @endif
        </section>
    @endforeach
@endif
