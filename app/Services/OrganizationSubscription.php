<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class OrganizationSubscription
{
    public function activePlan(int $organization): ?object
    {
        $now = now();

        return DB::table('subscriptions')
            ->join('plan_prices', 'plan_prices.id', '=', 'subscriptions.plan_price_id')
            ->join('plans', 'plans.id', '=', 'plan_prices.plan_id')
            ->where('subscriptions.organization_id', $organization)
            ->whereNull('subscriptions.ended_at')
            ->whereIn('subscriptions.status', ['active', 'trialing'])
            ->where('subscriptions.current_period_start', '<=', $now)
            ->where('subscriptions.current_period_end', '>', $now)
            ->where('plans.is_active', true)
            ->first(['plans.name', 'plans.includes_3d']);
    }
}
