<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordRecoveryRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class PasswordRecoveryController extends Controller
{
    public function send(PasswordRecoveryRequest $request): RedirectResponse
    {
        try {
            Password::sendResetLink($request->validated());
        } catch (Throwable $error) {
            report($error);
        }

        return back()->with('status', 'Si existe una cuenta para ese correo, recibirás un enlace para restablecer tu contraseña.');
    }

    public function reset(PasswordRecoveryRequest $request): RedirectResponse
    {
        $status = Password::reset($request->validated() + ['password_confirmation' => $request->input('password_confirmation')],
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                });
                event(new PasswordReset($user));
            });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Contraseña actualizada.')
            : back()->withErrors(['email' => 'El enlace no es válido o ya venció.']);
    }
}
