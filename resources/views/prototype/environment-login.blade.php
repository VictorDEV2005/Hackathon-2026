@extends('layouts.access')

@section('title', 'Acceso a HidroMap')

@section('content')
    <div class="environment-workspace">
        <section class="panel">
            <h1>Acceso a HidroMap</h1>
            @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
            <p>Entra con una cuenta de tu organización para consultar o registrar datos.</p>
            @if ($errors->any())
                <p role="alert">{{ $errors->first() }}</p>
            @endif
            <form action="{{ route('environment.login', [], false) }}" method="post">
                @csrf
                <label>Correo<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required></label>
                <label>Contraseña<input name="password" type="password" autocomplete="current-password" required></label>
                <button class="button button-primary">Iniciar sesión</button>
            </form>
            <a class="text-link" href="{{ route('password.request') }}">Recuperar contraseña</a>
        </section>
    </div>
@endsection
