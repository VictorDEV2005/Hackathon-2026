# Requerimientos funcionales de HydroMap

HydroMap permite a una empresa controlar el consumo y costo del agua por instalación, monitorear descargas y dar seguimiento a requisitos ambientales. Este documento describe el comportamiento previsto del producto. La etapa actual valida los recorridos en Figma con datos ficticios. El acceso, la captura, las evaluaciones y las exportaciones se simulan en el prototipo.

[Prototipo empresarial en Figma](https://www.figma.com/proto/VQlOBasDsCH9YjVkBByL7q/?node-id=96-7371) · [Prioridades del MVP](mvp.md) · [Navegación del prototipo](prototipo.md)

## Actores y alcance

- **Administrador** · Configura la organización, los roles, las instalaciones y la asignación de usuarios.
- **Gerente** · Revisa indicadores, metas, costos y reportes de las instalaciones a las que tiene acceso.
- **Responsable ambiental** · Gestiona puntos de descarga, criterios de evaluación, muestreos, alertas e incidencias.
- **Operador** · Registra lecturas y mediciones en sus instalaciones según sus permisos.
- **Personal de mantenimiento** · Consulta y atiende incidencias asignadas y documenta acciones correctivas.
- **Auditor o usuario de consulta** · Consulta datos, reportes y evidencia autorizados con permisos de solo lectura.

Los perfiles describen responsabilidades iniciales. La matriz detallada de acciones permitidas por rol queda por definir. En todos los módulos, «toda la empresa» abarca únicamente las instalaciones autorizadas para el usuario.

## V1 · Gestión hídrica

### RF-01 · Acceso y recuperación

El usuario podrá iniciar sesión con correo y contraseña, cerrar sesión y solicitar la recuperación de su contraseña.

**Aceptación.** Una cuenta activa con credenciales válidas accede al dashboard. Una credencial inválida o una cuenta inactiva impide el acceso. La recuperación presenta la misma confirmación para correos registrados y no registrados.

### RF-02 · Usuarios, roles y alcance

El administrador podrá invitar usuarios, cambiar sus roles, asignar instalaciones y desactivar cuentas. El sistema aplicará los permisos también al consultar o descargar recursos mediante enlaces directos.

**Aceptación.** Un operador asignado a Planta Norte puede abrir sus lecturas. Una URL de otra instalación fuera de su alcance no revela datos. Un auditor puede consultar evidencia autorizada y sus intentos de edición son rechazados.

### RF-03 · Contexto de navegación

La aplicación mostrará la empresa, el perfil, la ruta de navegación y un selector de instalación. Las vistas con información histórica incluirán un selector de periodo. La barra superior dará acceso a las notificaciones disponibles.

**Aceptación.** Al seleccionar Planta Norte y noviembre, el dashboard refleja ese alcance y periodo. El selector muestra únicamente instalaciones autorizadas.

### RF-04 · Registro y catálogo de instalaciones

El usuario autorizado podrá registrar y editar una instalación con nombre, tipo, ubicación y responsable. El catálogo permitirá consultar tarjetas y tabla con consumo mensual, cantidad de medidores, puntos de descarga, alertas y estado ambiental cuando haya datos.

**Aceptación.** Una fábrica, un hotel o una planta de tratamiento se puede registrar y consultar en el catálogo. La ficha muestra el resumen y el acceso a los módulos disponibles para esa instalación.

### RF-05 · Inventario e historial de medidores

El usuario autorizado podrá administrar medidores por instalación y área, con identificador, nombre, tipo, unidad, estado y método de captura. La ficha mostrará última lectura, fecha de actualización, historial, gráfica de consumo y alertas relacionadas cuando estén disponibles.

**Aceptación.** El detalle de un medidor muestra sus propias lecturas en orden cronológico. La captura manual funciona para los medidores configurados para ese método. La captura automática se incorpora como servicio avanzado.

### RF-06 · Captura y cálculo de consumo

El usuario podrá registrar una lectura con instalación, área, medidor, fecha y hora, valor actual, unidad, observaciones y evidencia fotográfica opcional. Para un medidor acumulativo, el sistema mostrará la lectura anterior y calculará la diferencia antes de guardar.

**Aceptación.** Un medidor con lectura anterior de 4.820 m³ y lectura actual de 4.885 m³ muestra 65 m³. Al guardar, la lectura y su consumo aparecen en el historial. Un valor inferior al anterior requiere revisar si hubo reinicio, sustitución o error de captura. Una primera lectura puede servir como línea base.

### RF-07 · Dashboard y análisis de consumo

El usuario podrá consultar consumo acumulado y promedio diario, costo en MXN, variación, avance respecto a la meta y proyección al cierre del mes. Podrá cambiar entre tendencias diarias, semanales y mensuales, comparar periodos y consultar distribución por instalación y área. El dashboard dará acceso directo al registro de lecturas.

**Aceptación.** Una lectura guardada actualiza los indicadores del alcance y periodo afectados. La variación sin un periodo anterior comparable se presenta como no disponible. En V2 el dashboard incorpora volumen descargado, mediciones evaluadas dentro de criterio, tendencias ambientales, alertas, incidencias y próximos muestreos.

### RF-08 · Metas, tarifas y configuración

El administrador podrá configurar información empresarial, metas de consumo y tarifas con moneda y vigencia. La aplicación permitirá gestionar el perfil y, según la fase, frecuencia de muestreo, parámetros, límites, notificaciones, seguridad, integraciones y plan contratado.

**Aceptación.** Una tarifa vigente de 20 MXN/m³ aplicada a un consumo de 65 m³ produce 1.300 MXN. Si falta una tarifa aplicable, el costo se presenta como no disponible. El avance de una meta se calcula en el alcance y periodo para los que se configuró.

### RF-09 · Reportes y exportación

El usuario podrá elegir tipo de reporte, alcance y periodo, consultar una vista previa con indicadores, gráficas e identidad empresarial y exportar en PDF, Excel o CSV. El historial permitirá consultar reportes previos. V1 incluye consumo, costos, comparación de instalaciones y metas. V2 añade descargas, calidad del agua, evaluación ambiental, alertas, incidencias y evidencias.

**Aceptación.** La vista previa y la exportación usan los mismos filtros y cifras. El historial solo muestra reportes autorizados. El prototipo simula la descarga.

## V2 · Gestión ambiental

### RF-10 · Puntos de descarga y muestreo

El responsable ambiental podrá registrar puntos de descarga con instalación, destino y parámetros aplicables. El módulo mostrará volumen descargado, último muestreo, resultados fuera de criterio y próximos análisis programados.

**Aceptación.** La ficha de un punto identifica su instalación y distingue mediciones registradas de muestreos programados. El formulario ofrece los parámetros configurados para ese punto.

### RF-11 · Registro de mediciones

El usuario autorizado podrá registrar resultados con punto de descarga, fecha de muestreo, parámetro, valor, unidad, método, laboratorio o responsable, evidencia y observaciones. El módulo mostrará tendencias y comparaciones con los criterios configurados. El catálogo podrá incluir pH, temperatura, DBO, DQO, grasas y aceites, sólidos suspendidos, turbidez y conductividad.

**Aceptación.** Un resultado registrado aparece en el historial del punto correspondiente con su unidad, fecha y evidencia. Una unidad incompatible con el criterio impide clasificar el resultado hasta resolver la discrepancia.

### RF-12 · Evaluación y seguimiento ambiental

El responsable ambiental podrá configurar criterios por punto, parámetro y vigencia. La matriz mostrará resultado, unidad, fecha, criterio, referencia y estado. El módulo permitirá consultar historial, evidencias y próximas obligaciones. Los estados serán dentro del límite, próximo al límite, fuera del límite, pendiente de evaluación y no aplica.

**Aceptación.** Una medición comparable conserva una referencia al criterio y versión usados. Si falta un criterio aplicable, queda pendiente de evaluación. El estado «No aplica» refleja una determinación explícita. Los valores del prototipo se identifican como ilustrativos y los resultados se presentan como apoyo al seguimiento ambiental.

### RF-13 · Centro de alertas

El sistema podrá generar alertas por consumo inusual, meta excedida, posible fuga, medición próxima al límite o fuera de criterio, muestreo pendiente, documento próximo a vencer o medidor sin actualización. El usuario podrá filtrar por instalación, origen, prioridad y estado, revisar evidencia, marcar como revisada, asignar responsable o generar una incidencia. Las prioridades serán informativa, preventiva, alta y crítica.

**Aceptación.** Cuando se cumple una regla configurada, la alerta identifica el evento, la instalación, la fecha y el origen. El usuario puede abrirla y asignar un responsable autorizado. Una posible fuga se registra como alerta para revisión.

### RF-14 · Seguimiento de incidencias

El usuario autorizado podrá consultar incidencias en tabla y Kanban, crear una desde una alerta y registrar responsable, prioridad, fecha límite, evidencias y acciones correctivas. Los estados serán pendiente, en investigación, en atención, resuelta y cerrada. El historial conservará quién hizo cada cambio y cuándo.

**Aceptación.** Una incidencia creada desde una alerta conserva el vínculo y la instalación. Al registrar una acción correctiva y cerrar el seguimiento, el resultado y el cambio de estado aparecen en el historial.

### RF-15 · Laboratorios y estudios

El responsable ambiental podrá administrar un directorio de laboratorios, consultar sus análisis y documentación de acreditación y alcance, solicitar muestreos y adjuntar resultados. El módulo mostrará estudios programados, resultados recibidos e historial por instalación.

**Aceptación.** Una solicitud queda vinculada a una instalación y un punto de descarga. Al adjuntar un informe, se puede identificar el estudio y consultar su evidencia. Las cotizaciones y contrataciones del marketplace se representan como propuesta visual.

## Servicios avanzados

### RF-16 · HydroMap 3D y levantamientos

Cuando el servicio esté habilitado, el usuario autorizado podrá consultar levantamientos, comparar fechas y explorar el modelo de una instalación. El visor ofrecerá vista satelital, navegación 3D, panel de capas y detalle de medidores, sensores, descargas, zonas de riesgo e incidencias georreferenciadas.

**Aceptación.** La ficha muestra Modelo 3D cuando hay un modelo disponible. Al seleccionar un punto en el visor se muestra su información contextual. Sin el servicio habilitado, HydroMap 3D presenta un estado informativo con opción de solicitar información y los flujos de gestión hídrica siguen disponibles.

### RF-17 · Captura automática e integraciones

En una etapa avanzada, los usuarios autorizados podrán asociar medidores o sensores compatibles a una instalación y consultar su estado y el origen de sus lecturas.

**Aceptación.** Una lectura recibida se vincula al medidor correspondiente, conserva fecha y origen y se incorpora al historial. Reprocesar el mismo evento evita duplicar la lectura o su consumo. En el prototipo se muestra la propuesta de integración.

## Decisiones por cerrar antes de implementar

- Matriz de acciones por rol, alcance por instalación y reglas de asignación.
- Corrección, reinicio y reemplazo de medidores, validación de lecturas duplicadas o fuera de orden y política de recálculo.
- Reglas de tarifas, metas y proyecciones, incluidos periodos parciales y cambios de tarifa.
- Criterios ambientales por punto y vigencia, bandas de proximidad, reglas de alertas y responsables de aprobar cambios.
- Transiciones permitidas de incidencias, aprobación de cierre y responsables de conservar las evidencias.
