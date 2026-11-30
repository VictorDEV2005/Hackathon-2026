<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;

class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activeOrganization() !== null;
    }

    public function view(User $user, Facility $facility): bool
    {
        $organization = $user->activeOrganization();

        return $organization !== null && (int) $facility->organization_id === (int) $organization->id;
    }
}