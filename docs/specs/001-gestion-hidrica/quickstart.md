# Guía de aceptación 001 · Gestión hídrica

[Especificación](spec.md) · [Tareas](tasks.md) · [Desarrollo local](../../desarrollo-local.md)

Este recorrido se ejecutará cuando esté implementada la V1. Usa una instancia PostgreSQL de pruebas y semillas reproducibles. El [prototipo en Figma](https://www.figma.com/proto/VQlOBasDsCH9YjVkBByL7q/?node-id=96-7371) permite revisar el diseño mientras tanto.

## Datos de prueba

- Organización Grupo Horizonte, con Planta Norte y Planta Bajío.
- Operador con acceso a Planta Norte y gerente con acceso a ambas instalaciones. Incluye una cuenta de otra organización.
- Planta Norte con medidor acumulativo MED-001, lectura anterior de 4.820 m³ y una tarifa de 20 MXN/m³ vigente para todo el intervalo de prueba.
- Un periodo fijo con datos y otro sin lecturas. Define una meta para el primero y deja el segundo sin tarifa ni meta.

## Recorrido

1. Inicia sesión como operador. Confirma que el selector se limita a Planta Norte y que la URL directa de Planta Bajío rechaza el acceso.
2. Abre MED-001 y registra 4.885 m³ en una fecha posterior del periodo de prueba. Comprueba que la vista previa muestra 65 m³ y que una sola lectura aparece en el historial.
3. Abre el dashboard para ese periodo y planta. Confirma el incremento de 65 m³ y 1.300 MXN respecto al estado anterior. Cambia al periodo vacío y comprueba el estado sin datos.
4. Inicia sesión como gerente. Verifica los totales consolidados y consulta la vista previa del reporte de Planta Norte. Exporta PDF, Excel y CSV y compara sus cifras con la vista previa.
5. Intenta consultar una descarga o evidencia de Grupo Horizonte desde la otra organización. Confirma que el acceso se rechaza.

Registra el resultado y los fallos junto con la salida de `php artisan test`, `vendor/bin/pint --test` y `npm run build`.
