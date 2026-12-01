<?php

namespace App\Policies;

class WaterPolicy
{
    public function canOpenSection(object $membership, string $section): bool
    {
        return match ($section) {
            'usuarios' => $membership->role === 'admin' && $membership->facility_scope === 'all',
            'configuracion' => in_array($membership->role, ['admin', 'manager'], true),
            default => true,
        };
    }

    public function write(object $membership, string $operation): void
    {
        $roles = match ($operation) {
            'organization', 'membership', 'target', 'rate' => ['admin'],
            'facility', 'meter', 'area' => ['admin', 'manager'],
            'reading' => ['admin', 'manager', 'operator'],
            'alert', 'incident' => ['admin', 'manager', 'environmental_lead'],
            'event' => ['admin', 'manager', 'environmental_lead', 'maintenance'],
            'report' => ['admin', 'manager', 'environmental_lead', 'operator', 'maintenance', 'auditor'],
        };
        abort_unless(in_array($membership->role, $roles, true), 403);
    }
}
