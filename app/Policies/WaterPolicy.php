<?php

namespace App\Policies;

class WaterPolicy
{
    public function write(object $membership, string $operation): void
    {
        $roles = match ($operation) {
            'organization', 'membership' => ['admin'],
            'facility', 'meter', 'area', 'target', 'rate' => ['admin', 'manager'],
            'reading' => ['admin', 'manager', 'operator'],
            'alert', 'incident' => ['admin', 'manager', 'environmental_lead'],
            'event' => ['admin', 'manager', 'environmental_lead', 'maintenance'],
            'report' => ['admin', 'manager', 'environmental_lead', 'operator', 'maintenance', 'auditor'],
        };
        abort_unless(in_array($membership->role, $roles, true), 403);
    }
}
