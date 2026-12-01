# Arquitectura inicial

El diseño técnico para una etapa posterior parte de un monolito Laravel con Blade, Vite y PostgreSQL. La aplicación de demostración existente precede al rediseño. El visor puede integrarse como módulo JavaScript aislado y los archivos privados de evidencia requieren acceso autorizado.

## Estructura al inicializar Laravel

```text
app/Http/Controllers/     Entradas web
app/Http/Requests/        Validación de formularios
app/Models/               Entidades y relaciones
app/Policies/             Autorización por recurso
database/migrations/      Cambios de esquema
database/factories/       Datos para pruebas
database/seeders/         Datos para la demo
resources/views/          Interfaz en español
resources/js/             Módulos del navegador
routes/web.php            Rutas del producto
tests/Feature/            Flujos y restricciones
docs/                     Documentación del proyecto
```

## Modelo de datos propuesto

- **organizations**, **users** y **organization_user**. Las membresías registran el rol y pueden limitar el acceso por instalación.
- **facilities** y **facility_areas**. Una organización tiene instalaciones de distintos tipos. Una presa es un tipo posible.
- **meters** y **meter_readings**. Los medidores pertenecerán a una instalación y podrán asociarse a un área. Las lecturas conservan fecha, valor, unidad, origen y evidencia opcional.
- **consumption_targets** y **water_rates**. Metas por periodo y tarifas con vigencia para calcular indicadores y costos.
- **discharge_points**, **samples**, **sample_results** y **evaluation_criteria**. Relacionan las descargas, sus mediciones y los criterios aplicables por parámetro y periodo. Se conserva la procedencia del criterio y su versión.
- **laboratories** y **reports**. Registran estudios, evidencias y reportes por alcance y periodo.
- **alerts**. Una alerta conserva instalación, origen, fecha, prioridad, estado y responsable. Su origen puede ser un medidor, un punto de descarga u otra obligación registrada.
- **incidents** e **incident_events**. Una incidencia puede originarse en una alerta y conserva estado y responsable. Los eventos registran actor, fecha y cambio realizado.
- **surveys**, **survey_assets** y **risk_zones**. Son recursos opcionales de HydroMap 3D vinculados a la instalación.

Usa claves foráneas e índices para las relaciones consultadas y para el alcance por organización. Define las unidades en el modelo y conserva fechas en UTC con presentación local. Separa el estado de verificación de la alerta del estado de atención de la incidencia.

## Estado actual de medidores y consumo (prototipo)

- Esquema implementado: `facilities`, `facility_areas`, `meters` y `meter_readings` (unicidad por medidor y fecha). Aún no existen `organizations` ni alcance por organización.
- El consumo de una lectura es su diferencia contra la anterior; las líneas base (primera lectura o reinicio) no suman. `App\Services\ConsumptionSummary` calcula totales, costo, variación, proyección y desglose a partir de esas filas, y `App\Actions\RecordMeterReading` valida y guarda cada captura dentro de una transacción.
- La tarifa (`rate_per_m3`) y la meta mensual (`monthly_target_m3`) salen de `config/hydromap.php` como valores de demostración hasta que la configuración se persista.
- `MeterSeeder` carga datos ficticios y reemplaza las lecturas de MED-001, MED-021 y MED-034. Las pantallas toman como mes de referencia el de la lectura más reciente.
- Desviación temporal: `APP_TIMEZONE` es `America/Mexico_City` y las fechas se guardan en hora local, no en UTC. Falta convertir en la presentación y al capturar.
