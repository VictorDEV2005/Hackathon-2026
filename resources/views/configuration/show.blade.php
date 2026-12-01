@extends('layouts.hydromap')

@section('title', $page['title'])

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ $page['category'] }}</p>
            <h1>{{ $page['title'] }}</h1>
            <p class="intro">{{ $page['description'] }}</p>
        </div>
        <button class="button button-primary" type="button" data-demo-action="Cambios guardados en esta demostración.">Guardar cambios</button>
    </div>

    <section class="panel config-panel" aria-labelledby="preferences-title">
        <div class="panel-heading"><div><h2 id="preferences-title">Preferencias empresariales</h2></div></div>
        <table class="data-table">
            <thead><tr><th scope="col">Sección</th><th scope="col">Configuración</th></tr></thead>
            <tbody>
                @foreach ($preferences as $row)
                    <tr><th scope="row">{{ $row['section'] }}</th><td>{{ $row['value'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <div class="config-grid">
        <section class="panel" aria-labelledby="targets-title">
            <div class="panel-heading"><div><h2 id="targets-title">Metas de consumo</h2><p>Por alcance y periodo</p></div></div>
            <table class="data-table">
                <thead><tr><th scope="col">Alcance</th><th scope="col">Periodo</th><th scope="col">Meta</th></tr></thead>
                <tbody>
                    @foreach ($targets as $row)
                        <tr><td>{{ $row['scope'] }}</td><td>{{ $row['period'] }}</td><td>{{ $row['target'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="panel" aria-labelledby="rates-title">
            <div class="panel-heading"><div><h2 id="rates-title">Tarifas</h2><p>Con moneda y vigencia</p></div></div>
            <table class="data-table">
                <thead><tr><th scope="col">Alcance</th><th scope="col">Tarifa / m³</th><th scope="col">Moneda</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Estado</th></tr></thead>
                <tbody>
                    @foreach ($rates as $row)
                        <tr>
                            <td>{{ $row['scope'] }}</td><td>{{ $row['price'] }}</td><td>{{ $row['currency'] }}</td>
                            <td>{{ $row['from'] }}</td><td>{{ $row['to'] }}</td>
                            <td><span class="status-pill {{ $row['tone'] }}">{{ $row['status'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>

    <section class="panel config-panel" aria-labelledby="costs-title">
        <div class="panel-heading"><div><h2 id="costs-title">Costo calculado</h2><p>Consumo × tarifa vigente (ejemplo)</p></div></div>
        <table class="data-table">
            <thead><tr><th scope="col">Instalación</th><th scope="col">Consumo</th><th scope="col">Tarifa</th><th scope="col">Costo</th></tr></thead>
            <tbody>
                @foreach ($costs as $row)
                    <tr>
                        <td>{{ $row['installation'] }}</td>
                        <td>{{ number_format($row['consumption']) }} m³</td>
                        <td>{{ $row['rate'] === null ? 'Sin tarifa' : '$'.number_format($row['rate'], 2).' MXN/m³' }}</td>
                        <td>{{ $row['cost'] === null ? 'No disponible' : '$'.number_format($row['cost'], 2).' MXN' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
