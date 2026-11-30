<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardFilterRequest;
use App\Models\Facility;
use App\Models\Organization;
use App\Models\User;
use App\Services\ConsumptionAnalyticsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ConsumptionAnalyticsService $analyticsService
    ) {}

    public function index(DashboardFilterRequest $request): View
    {
        $user = Auth::user() ?? User::query()->first();
        $organization = $user?->activeOrganization() ?? Organization::query()->firstOrFail();

        if ($user) {
            Gate::forUser($user)->authorize('viewAny', Facility::class);
        }

        $validated = $request->validated();
        $selectedFacility = null;

        if (! empty($validated['facility_id'])) {
            $selectedFacility = Facility::query()->findOrFail($validated['facility_id']);

            if ($user) {
                Gate::forUser($user)->authorize('view', $selectedFacility);
            } elseif ((int) $selectedFacility->organization_id !== (int) $organization->id) {
                abort(403);
            }
        }

        $periodMonth = $validated['period'] ?? Carbon::now()->format('Y-m');
        $comparePeriodMonth = $validated['compare_period'] ?? null;
        $granularity = $validated['granularity'] ?? 'daily';

        $facilities = $organization->facilities()->orderBy('name')->get();
        $availablePeriods = $this->buildAvailablePeriods();

        $analytics = $this->analyticsService->buildDashboardData(
            $organization,
            $selectedFacility,
            $periodMonth,
            $comparePeriodMonth,
            $granularity
        );

        return view('dashboard.index', [
            'organization' => $organization,
            'currentUser' => $user,
            'facilities' => $facilities,
            'selectedFacility' => $selectedFacility,
            'availablePeriods' => $availablePeriods,
            'analytics' => $analytics,
        ]);
    }

    private function buildAvailablePeriods(): array
    {
        $periods = [];
        $base = Carbon::now()->startOfMonth();

        for ($i = 0; $i < 6; $i++) {
            $month = $base->copy()->subMonths($i);
            $periods[] = [
                'value' => $month->format('Y-m'),
                'label' => ucfirst($month->locale('es')->isoFormat('MMMM YYYY')),
            ];
        }

        return $periods;
    }
}