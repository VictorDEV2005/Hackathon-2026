<div class="band">
    <section id="membresias" class="section">
        <h2>Servicio</h2>
        <p class="section-intro">Una sola membresía con todo lo que tu organización necesita para gestionar el agua.</p>
        <div class="membresia-grid">
            @foreach ($membresias as $membresia)
                <article class="membresia-card">
                    <h3>{{ $membresia['name'] }}</h3>
                    <p class="membresia-price">${{ number_format($membresia['price']) }} MXN <span>/ mes</span></p>
                    <p>{{ $membresia['description'] }}</p>
                    <ul class="membresia-features">
                        @foreach ($membresia['features'] as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a class="btn btn-solid" href="mailto:contacto@hydromap.example?subject=Membresía {{ $membresia['name'] }}">Solicitar información</a>
                </article>
            @endforeach
        </div>
    </section>
</div>