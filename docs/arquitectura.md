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
- **surveys**, **survey_assets** y **risk_zones**. Son recursos opcionales de HidroMap 3D vinculados a la instalación.

Usa claves foráneas e índices para las relaciones consultadas y para el alcance por organización. Define las unidades en el modelo y conserva fechas en UTC con presentación local. Separa el estado de verificación de la alerta del estado de atención de la incidencia.

## Persistencia ambiental

Aguas residuales, Cumplimiento normativo y Laboratorios usan las rutas autenticadas de `/ambiental`. Laravel deriva la organización de una membresía activa y limita puntos, muestras, resultados y evidencias a las instalaciones autorizadas. El directorio de laboratorios pertenece a la organización. Los roles admin, manager y environmental_lead pueden configurar el módulo. El rol operator puede programar muestreos, registrar mediciones, solicitar estudios y adjuntar informes dentro de su alcance.

La migración `2026_11_30_000001_extend_environmental_workflows` amplía las tablas existentes. `discharge_samples` distingue muestras programadas, mediciones y solicitudes con un laboratorio asignado. Los resultados conservan la unidad, la clasificación y el identificador de la versión aplicada. Agregar un criterio evalúa los resultados pendientes dentro de su vigencia. Las escrituras de criterios y mediciones se serializan por punto. PostgreSQL conserva la ruta del archivo y Laravel autoriza la descarga desde el disco privado.

Medidores muestra las últimas mediciones de calidad por instalación autorizada. Las nuevas capturas y criterios usan pH (adimensional), temperatura (°C) o grasas y aceites (mg/L). El historial ambiental conserva las mediciones anteriores. Las lecturas volumétricas siguen su flujo de consumo en m³ o litros.

## Gestión hídrica y seguimiento autenticados

- Los formularios operativos se autorizan con la membresía activa. Administración con alcance total controla membresías, roles, asignaciones y datos de la empresa. Administración configura metas y tarifas en las instalaciones autorizadas. Gerencia gestiona inventario y consulta indicadores y reportes. Operación captura lecturas manuales. El responsable ambiental gestiona criterios, alertas e incidencias. Mantenimiento registra acciones únicamente en las incidencias asignadas. Auditoría consulta.
- HidroMap ofrece una membresía integral. El acceso operativo se deriva de la membresía activa en `organization_user`, el rol y el alcance por instalación. HidroMap 3D valida además que el archivo corresponda a una instalación autorizada. La migración `2026_12_01_000001_remove_legacy_subscription_plans` retira de forma permanente las tablas anteriores de planes, precios, suscripciones y facturas.
- El menú muestra Usuarios y roles a administración con alcance total. Configuración está disponible para administración y gerencia, con edición reservada a administración según el alcance. Los formularios ambientales muestran las acciones permitidas por la misma política que valida las operaciones en el servidor.
- Una lectura acumulativa utiliza la lectura anterior como referencia. Se rechazan fechas anteriores, duplicadas o futuras. Un reinicio o sustitución explícitos abren una línea base. Cada delta se asigna a la fecha local de la lectura con la tarifa de esa fecha. Una vigencia tarifaria termina al iniciar su fecha de fin. Los costos agregados requieren una tarifa en MXN para cada lectura del alcance.
- Los reportes conservan una copia de sus cifras, el alcance de las instalaciones y el solicitante. La descarga vuelve a validar el alcance vigente. La migración `2026_11_30_000002_extend_water_workspace` añade tipo de medidor, motivo de línea base, instantáneas de reportes y claves de deduplicación de alertas.
- El motor evalúa límites ambientales, próximos muestreos, acreditaciones, metas y medidores. El consumo inusual usa un umbral inicial de 50 % sobre la referencia de las dos tasas anteriores. La posible fuga requiere dos intervalos consecutivos por encima de esa referencia y se registra como alerta para revisión. Estos umbrales son decisiones técnicas iniciales para validación del equipo.
- El dashboard permite comparar dos meses dentro del mismo alcance autorizado. Los intervalos se alinean por día del mes o por bloques consecutivos de siete días. Un intervalo sin lecturas aparece como «Sin datos».
- Las lecturas y metas aceptan cantidades escritas a la mexicana: `4.866` son 4866, `4.866,5` son 4866,5 y `4885.5` son 4885,5. `App\Support\DecimalInput` las normaliza en `WaterRequest` y `resources/js/app.js` aplica la misma regla a la estimación de consumo. Los formularios marcan con `*` los campos obligatorios.
- Al guardar una lectura se abre `/gestion/lectura/{id}` («Lectura registrada») con la lectura anterior, el consumo calculado o el motivo de la línea base y accesos al historial y al dashboard; solo se muestra si la lectura pertenece al alcance del usuario. El historial de un medidor admite filtrar por fechas (`from` y `to`, día local de la organización). La base guarda `timestamptz` en UTC y las pantallas usan `organizations.timezone`.
