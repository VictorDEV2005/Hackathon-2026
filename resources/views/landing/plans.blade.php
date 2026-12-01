
<section id="plans" class="section">
    <h2>Planes</h2>
        <p class="section-intro">Elige el plan que se adapta a tu organización.</p>
      <div class="plans-grid">

          @foreach ($plans as $plan)
             <article class="plan-card {{ $plan['featured'] ? 'is-featured' : ''}}">
                 <h3>{{ $plan['name'] }}</h3>
                 <p class="plan-price">${{ number_format($plan['price']) }} MXN <span>/ mes</span></p>
                  <p><br>{{ $plan['description'] }}</p>

                 <ul class="plan-features">
                     @foreach ($plan['features'] as $feature)
                         <li>{{ $feature }}</li>
                     @endforeach
                 </ul>

                    <a class="btn btn-solid" href="mailto:contacto@hydromap.example?subject=Plan {{ $plan['name'] }}">Solicitar información </a>
              </article>
          @endforeach
      </div>
      <p class="section-intro"><br><br>Precios ilustrativos para la demostración.</p>
</section>