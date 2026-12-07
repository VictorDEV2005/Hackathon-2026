@extends('layouts.access')

@section('title', 'Seleccionar empresa')

@section('content')
    <section class="panel environment-workspace">
        <h1>Selecciona una empresa</h1>
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        @if ($companies->isNotEmpty())
            <form action="{{ route('login.company.store', [], false) }}" method="post">
                @csrf
                <label>Empresa
                    <select name="company" required>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button">Continuar</button>
            </form>
        @else
            <p>La cuenta ya no tiene empresas activas asociadas.</p>
        @endif
        <a class="text-link" href="{{ route('login') }}">Volver al inicio de sesión</a>
    </section>
@endsection
