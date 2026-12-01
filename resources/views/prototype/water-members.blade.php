@if ($role === 'admin' && $context['membership']->facility_scope === 'all')
    @php
        $memberFields = fn ($member = null) => [
            $member ? ['user', '', 'hidden', $member->user_id] : ['email', 'Correo', 'email'],
            ['role', 'Rol', 'select', $member?->role ?? 'operator', $roles],
            ['scope', 'Alcance', 'select', $member?->facility_scope ?? 'assigned', ['assigned' => 'Asignaciones', 'all' => 'Toda la empresa']],
            ['facilities', 'Instalaciones asignadas', 'multiple', $assignments->get($member?->user_id, collect())->pluck('facility_id')->all(), $facilities],
            ['active', 'Estado', 'select', $member && ! $member->is_active ? 0 : 1, [1 => 'Activo', 0 => 'Inactivo']],
        ];
    @endphp
    <details class="panel"><summary>Invitar usuario</summary>
        @include('prototype.water-form', ['operation' => 'membership', 'fields' => $memberFields()])
    </details>
    <section class="panel"><h2>Membresías</h2>
        @foreach ($members as $member)
            <details><summary>{{ $member->name }} · {{ $roles[$member->role] }} · {{ $member->is_active ? 'Activo' : 'Inactivo' }}</summary>
                <p>{{ $member->email }}</p>
                @if ((int) $member->user_id !== $context['user']->id)
                    @include('prototype.water-form', ['operation' => 'membership', 'fields' => $memberFields($member)])
                @endif
            </details>
        @endforeach
    </section>
@else
    <section class="panel"><p>Esta sección la administra el responsable de accesos de la empresa.</p></section>
@endif
