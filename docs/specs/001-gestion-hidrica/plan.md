# Plan técnico 001 · Gestión hídrica por instalación

[Especificación](spec.md) · [Tareas](tasks.md) · [Arquitectura del proyecto](../../arquitectura.md) · [Constitución](../../../CONSTITUTION.md)

## Punto de partida

Laravel 13, PHP 8.3 o posterior, PostgreSQL, Blade y Vite. La raíz contiene el catálogo de presas de demostración. El primer incremento introduce el dominio de instalaciones y usa los patrones de Laravel. La conexión a una instancia PostgreSQL y la ejecución de migraciones contra ella se verificarán en la fase de entorno.

## Diseño de implementación

- **Dominio.** `organizations` y membresías para el alcance. `facilities` y `facility_areas` para ubicación. `meters` y `meter_readings` para captura. `consumption_targets` y `water_rates` para indicadores. Diseñar el historial de reportes al cerrar su contrato de generación.
- **Autorización.** Recuperar cada recurso dentro de la organización y las instalaciones autorizadas. Usar políticas para las acciones y el acceso a archivos privados. El parámetro de instalación o periodo de una solicitud solo sirve como filtro.
- **Captura.** Usar Form Requests para validar entrada y una transacción para recuperar la última lectura, calcular y guardar. Aplicar restricciones de base de datos y serializar capturas del mismo medidor para evitar consumos inconsistentes.
- **Agregación.** Compartir la lógica de filtros, unidades, fechas y cálculos entre dashboard y reportes. Usar aritmética decimal para volúmenes y costos. Documentar la regla de vigencia y redondeo antes de implementarla.
- **Interfaz.** Usar Blade con el sistema visual de HydroMap. Reutilizar componentes para navegación, filtros, métricas, formularios, tablas y estados sin datos.
- **Migración del prototipo.** Revisar referencias a `/presas` antes de cambiar la portada a la experiencia empresarial. Actualizar documentación y pruebas al cambiar la entrada.

## Secuencia y verificaciones

1. **Base y decisiones.** Validar alcance por rol y reglas de cálculo. Configurar una base de pruebas separada y comprobar migraciones y datos reproducibles.
2. **Acceso e instalaciones.** Implementar HU-01 y comprobar autenticación, aislamiento por organización e instalaciones y estados vacíos.
3. **Medidores y lecturas.** Implementar HU-02 con evidencia privada y cubrir primera lectura, diferencia, duplicados, fecha inválida y acceso directo a archivos. Verificar capturas concurrentes con PostgreSQL.
4. **Indicadores y reportes.** Probar HU-03 y HU-04 con periodos fijos, tarifas vigentes, datos ausentes, filtros y concordancia entre vista previa y exportaciones.
5. **Integración.** Ejecutar `php artisan test`, `vendor/bin/pint --test` y `npm run build`. Recorrer el flujo de la [guía de aceptación](quickstart.md).

## Flujo de ramas

Realiza los cambios en `desarrollo`. Abre la integración hacia `develop` al completar el incremento y usa `develop` → `main` para publicar una versión aceptada. La última verificación dejó pendiente publicar `develop` en GitHub. Confirma que la rama remota esté disponible antes de abrir el primer PR.
