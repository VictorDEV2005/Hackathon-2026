# Especificación 001 · Gestión hídrica por instalación

**Estado:** propuesta lista para revisión. **Entrega:** V1 del producto. **Rama de trabajo:** `desarrollo`.

[Requerimientos funcionales](../../requerimientos-funcionales.md) · [Plan técnico](plan.md) · [Tareas](tasks.md) · [Prototipo empresarial](https://www.figma.com/proto/VQlOBasDsCH9YjVkBByL7q/?node-id=96-7371)

## Objetivo

Una empresa puede controlar su consumo de agua y sus costos por instalación. La demostración empieza con una cuenta autorizada, pasa por el registro de una lectura y termina con un dashboard y un reporte que muestran el mismo resultado.

La V1 implementa los requerimientos RF-01 a RF-09. El diseño de gestión ambiental (RF-10 a RF-15) y los servicios avanzados (RF-16 y RF-17) se detallarán en especificaciones posteriores. La aplicación actual es una base Laravel con un catálogo ficticio de presas. Figma sirve como referencia de UX y estados visuales.

## Historias y aceptación

### HU-01 · Administrar acceso e instalaciones (RF-01 a RF-04)

Como administrador, quiero dar acceso por organización e instalación y mantener su directorio. Como usuario, quiero iniciar sesión y reconocer la empresa, el alcance y el periodo que estoy consultando.

- Dada una cuenta activa, cuando inicia sesión, ve el dashboard de su organización. Puede cerrar sesión. La recuperación muestra una confirmación uniforme.
- Dado un operador asignado a Planta Norte, cuando consulta otra instalación mediante su identificador o una URL directa, se rechaza el acceso sin revelar datos. La vista consolidada abarca solamente sus instalaciones autorizadas.
- Dado un administrador autorizado, cuando registra o edita una instalación, la ficha y las vistas de tabla y tarjetas muestran el cambio. El tipo puede ser fábrica, hotel, hospital, planta de tratamiento u otro sitio que utilice agua.

### HU-02 · Gestionar medidores y registrar lecturas (RF-05 y RF-06)

Como operador, quiero capturar lecturas de medidores acumulativos para conocer el consumo real y consultar su historial.

- Dado un medidor en m³ con lectura anterior de 4.820 m³, cuando registro 4.885 m³, la vista previa muestra 65 m³ y el historial muestra una sola lectura con ese consumo.
- Dado un medidor sin lecturas, cuando registro la primera, queda como línea base sin consumo calculado. Si el valor es inferior a la lectura anterior o la fecha no avanza, la captura ordinaria informa el problema antes de persistir.
- Si se adjunta evidencia, solo la pueden consultar usuarios autorizados para la instalación. El historial indica quién registró la lectura y cuándo.

### HU-03 · Consultar consumo, metas y costos (RF-07 y RF-08)

Como gerente, quiero consultar el consumo consolidado o por instalación y compararlo contra el periodo anterior, la meta y el costo.

- Al guardar una lectura, los indicadores y gráficas se actualizan para el alcance y periodo correspondientes. Los totales por área y por instalación concilian con el total consolidado según los filtros.
- Con un consumo de 65 m³ y tarifa aplicable de 20 MXN/m³, el costo muestra 1.300 MXN. Una tarifa o meta faltante se representa como dato no disponible.
- El dashboard distingue un consumo de cero de un periodo sin lecturas comparables. El administrador puede configurar metas y tarifas con vigencia.

### HU-04 · Consultar y exportar reportes (RF-09)

Como gerente o auditor, quiero consultar reportes de consumo, costos, metas y comparación de instalaciones dentro de mi alcance.

- Al seleccionar tipo, instalación y periodo, la vista previa muestra los mismos indicadores y cifras del dashboard para ese alcance.
- PDF, Excel y CSV aplican los filtros de la vista previa. El historial permite consultar solamente reportes autorizados, incluso mediante URL directa.

## Reglas propuestas para validar

- V1 admite captura manual de medidores acumulativos. Propuesta para correcciones, reinicios y reemplazos: capturar una nueva línea base mediante un flujo autorizado y conservar el historial. La captura ordinaria no debe reinterpretar una disminución como consumo.
- Propuesta para agregación: imputar el delta al periodo que contiene la fecha de la lectura que lo cierra. Revisar con el equipo cómo tratar intervalos que cruzan periodos o vigencias de tarifa.
- Propuesta para fechas: guardar instantes en UTC y resolver límites de periodos en la zona de la organización. Acordar la precisión, el redondeo y la fórmula de proyección antes de implementar los cálculos.
- Validar la matriz de roles, el alcance de edición de cada rol, los tipos y tamaño máximo de archivos y si hay campos de evidencia obligatorios.

## Criterio de entrega

El equipo demuestra el recorrido cuenta → instalación → medidor → lectura → dashboard → reporte con datos reproducibles. Las pruebas verifican cálculos, filtros y aislamiento entre organizaciones. El recorrido completo funciona sin contratar HydroMap 3D.
