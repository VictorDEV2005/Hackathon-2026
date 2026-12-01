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

- **Esquema:** `organizations`, `facilities`, `facility_areas`, `meters` y `meter_readings` (unicidad por medidor y fecha; las lecturas se eliminan con su medidor). `users.organization_id` y `facilities.organization_id` son nulos mientras no exista el alta de organizaciones.
- **Alcance por organización:** `App\Support\CurrentOrganization` resuelve la organización de la persona autenticada; sin sesión usa la de demostración (`hydromap.company`). Los scopes `visible()` de `Facility`, `Meter` y `MeterReading` y los bindings de rutas (`meter`, `reading`) aplican ese alcance antes de recuperar datos: un recurso de otra organización responde 404, incluida la evidencia. Pendiente: inicio de sesión, roles (operador, auditor) y políticas.
- **Captura:** `App\Actions\RecordMeterReading` guarda cada lectura en una transacción con `lockForUpdate` sobre el medidor. El consumo es la diferencia contra la lectura anterior; la primera lectura y una nueva línea base (reinicio o sustitución, con motivo obligatorio) no calculan consumo. Un valor menor o una fecha que no avanza se rechazan en la captura ordinaria.
- **Números:** los valores se escriben con punto de miles y coma decimal (`4.885`, `4.885,5`); `App\Support\Format::parseNumber` los interpreta igual en el navegador y en el servidor.
- **Indicadores:** `App\Services\ConsumptionSummary` calcula totales, costo, variación, proyección y desglose con una consulta por cálculo (la base suele estar en la nube). La tarifa (`rate_per_m3`) y la meta mensual (`monthly_target_m3`) salen de `config/hydromap.php` como valores de demostración hasta que Configuración se persista. Las pantallas usan como mes de referencia el de la lectura más reciente.
- **Fechas:** la base guarda UTC (`APP_TIMEZONE=UTC`); `HYDROMAP_TIMEZONE` (por defecto `America/Mexico_City`) define la zona en la que se capturan, filtran y muestran.
- **Datos de demostración:** `MeterSeeder` reemplaza las lecturas de MED-001, MED-021 y MED-034 (octubre semanal, noviembre diario).
- **Pruebas:** `phpunit.xml` usa SQLite en memoria. `PostgresMeterConstraintsTest` se omite con SQLite; ejecútalo contra una base PostgreSQL de pruebas separada con `DB_CONNECTION=pgsql`.
