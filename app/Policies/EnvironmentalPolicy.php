<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EnvironmentalPolicy
{
    public function membership(User $user, ?int $organization): object
    {
        $query = DB::table('organization_user')->where('user_id', $user->id)->where('is_active', true);
        $memberships = $organization ? $query->where('organization_id', $organization)->get() : $query->limit(2)->get();
        abort_unless($memberships->count() === 1, 403, 'Selecciona una organización activa al iniciar sesión.');

        return $memberships->first();
    }

    public function facilities(User $user, object $membership): Builder
    {
        return DB::table('facilities')->where('organization_id', $membership->organization_id)
            ->where('is_active', true)
            ->when($membership->facility_scope === 'assigned', fn (Builder $query) => $query->whereIn('id',
                DB::table('facility_user')->select('facility_id')
                    ->where('organization_id', $membership->organization_id)->where('user_id', $user->id)));
    }

    public function write(object $membership, string $operation): void
    {
        abort_unless($this->allowsWrite($membership, $operation), 403, 'Tu rol no puede realizar esta operación.');
    }

    public function allowsWrite(object $membership, string $operation): bool
    {
        $managers = ['admin', 'manager', 'environmental_lead'];
        $roles = in_array($operation, ['sampling', 'measurement', 'study', 'report'], true)
            ? [...$managers, 'operator'] : $managers;

        return in_array($membership->role, $roles, true);
    }
}
