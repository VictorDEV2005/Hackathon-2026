@extends('layouts.hydromap')

@section('title', $reservoir['name'])

@section('content')
    <a class="back" href="{{ route('reservoirs.index') }}">← Volver al catálogo</a>
    <h1>{{ $reservoir['name'] }}</h1>
    <p class="intro">{{ $reservoir['region'] }}, México</p>
    <section class="card card-body">
        <h2>Información general</h2>
        <dl class="details">
            <div><dt>Superficie</dt><dd>{{ $reservoir['area'] }} ha</dd></div>
            <div><dt>Estado ambiental</dt><dd><span class="status {{ $reservoir['level'] }}">{{ $reservoir['status'] }}</span></dd></div>
            <div><dt>Último levantamiento</dt><dd>{{ $reservoir['survey'] }}</dd></div>
        </dl>
    </section>
@endsection
