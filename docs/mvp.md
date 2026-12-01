# MVP de HidroMap

## Recorrido de la demo

Una persona operadora selecciona una instalación y un medidor, registra una lectura y consulta el consumo calculado. El dashboard muestra el impacto en consumo, costo y meta del periodo. La persona puede consultar la vista consolidada y previsualizar un reporte por instalación.

## Prioridades del producto

1. **Gestión hídrica.** Dashboard, instalaciones, consumo de agua, medidores, reportes y usuarios.
2. **Gestión ambiental.** Aguas residuales, cumplimiento normativo, alertas, incidencias y laboratorios.
3. **Servicios avanzados.** HidroMap 3D, levantamientos, fotogrametría, sensores e integración con medidores inteligentes.

La [especificación 001](specs/001-gestion-hidrica/spec.md) detalla las historias, el plan técnico, las tareas y el recorrido de aceptación de la V1.

## Criterios de aceptación de la demo

- El catálogo, la ficha, el medidor, el registro de lectura y el dashboard comparten datos ficticios coherentes.
- La lectura simulada muestra la unidad, el consumo calculado y la confirmación. El periodo y la instalación son visibles en el dashboard y el reporte.
- El módulo ambiental muestra mediciones, criterios ilustrativos y el recorrido de alerta a incidencia.
- El flujo básico funciona en el prototipo para una empresa sin servicio 3D.

## Entrega de esta etapa

Inicio de sesión como pantalla de entrada y espacio autenticado con persistencia en Laravel y PostgreSQL para los bloques 1 a 7. La integración de HidroMap 3D y de dispositivos externos conserva el alcance de servicios avanzados.
