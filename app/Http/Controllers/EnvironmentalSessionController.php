<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnvironmentalLoginRequest;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnvironmentalSessionController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        return $request->user()
            ? redirect()->route('prototype.show', 'dashboard')
            : view('prototype.environment-login');
    }

    public function store(EnvironmentalLoginRequest $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('prototype.show', 'dashboard');
        }

        $request->session()->forget('pending_company_login');
        $input = $request->validated();
        $guard = Auth::guard('web');
        if (! $guard->validate(['email' => $input['email'], 'password' => $input['password']])) {
            throw ValidationException::withMessages(['email' => 'Las credenciales son incorrectas.']);
        }

        $user = $guard->getLastAttempted();
        $memberships = $this->memberships($user->id)->limit(2)->pluck('organizations.id');

        if ($memberships->isEmpty()) {
            throw ValidationException::withMessages(['email' => 'La cuenta no tiene una empresa activa asociada.']);
        }
        if ($memberships->count() === 1) {
            return $this->complete($request, $user, (int) $memberships->first());
        }

        $request->session()->regenerate();
        $request->session()->put('pending_company_login', ['user' => $user->id, 'expires' => now()->addMinutes(5)->timestamp]);

        return redirect()->route('login.company');
    }

    public function companies(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }

        return view('prototype.company-selection', [
            'companies' => $this->memberships($user->id)->orderBy('organizations.name')->get(['organizations.id', 'organizations.name']),
        ]);
    }

    public function selectCompany(EnvironmentalLoginRequest $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }
        $company = (int) $request->validated('company');
        if (! $this->memberships($user->id)->where('organizations.id', $company)->exists()) {
            throw ValidationException::withMessages(['company' => 'Selecciona una empresa activa asociada a tu cuenta.']);
        }

        return $this->complete($request, $user, $company);
    }

    private function complete(Request $request, User $user, int $company): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('pending_company_login');
        $request->session()->put('environment_organization', $company);

        return redirect()->intended(route('prototype.show', 'dashboard'));
    }

    private function memberships(int $user): Builder
    {
        return DB::table('organization_user')->join('organizations', 'organizations.id', '=', 'organization_user.organization_id')
            ->where('organization_user.user_id', $user)->where('organization_user.is_active', true);
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('pending_company_login');
        if (! $pending || $pending['expires'] <= now()->timestamp) {
            $request->session()->forget('pending_company_login');

            return null;
        }

        return User::find($pending['user']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
