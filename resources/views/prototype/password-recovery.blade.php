@extends('layouts.access')

@section('title', isset($token) ? 'Restablecer contraseña' : 'Recuperar contraseña')

@section('content')
    <section class="panel environment-workspace">
        <h1>@yield('title')</h1>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        <form method="post" action="{{ route(isset($token) ? 'password.update' : 'password.email', [], false) }}">
            @csrf
            <label>Correo <input name="email" type="email" autocomplete="email" value="{{ old('email', request('email')) }}" required></label>
            @isset($token)
                <input name="token" type="hidden" value="{{ $token }}">
                <label>Nueva contraseña <input name="password" type="password" autocomplete="new-password" minlength="10" required></label>
                <label>Confirma la contraseña <input name="password_confirmation" type="password" autocomplete="new-password" required></label>
            @endisset
            <button class="button">{{ isset($token) ? 'Guardar contraseña' : 'Enviar enlace' }}</button>
        </form>
    </section>
@endsection
