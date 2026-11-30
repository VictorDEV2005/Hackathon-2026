@extends('layouts.hydromap')

@section('title', 'Gestión de presas')

@section('content')
    <h1>Gestión de presas</h1>
    <p class="intro">Consulta el estado ambiental y el último levantamiento de cada instalación.</p>

    <div class="cards">
        @foreach ($reservoirs as $slug => $reservoir)
            <article class="card">
                <div class="card-accent" aria-hidden="true"></div>
                <div class="card-body">
                    <span class="status {{ $reservoir['level'] }}">{{ $reservoir['status'] }}</span>
                    <h2>{{ $reservoir['name'] }}</h2>
                    <p>{{ $reservoir['region'] }} · {{ $reservoir['area'] }} ha</p>
                    <p>Último levantamiento · {{ $reservoir['survey'] }}</p>
                    <a class="button" href="{{ route('reservoirs.show', $slug) }}">Ver ficha <span class="sr-only">de {{ $reservoir['name'] }}</span></a>
                </div>
            </article>
        @endforeach
    </div>
@endsection
