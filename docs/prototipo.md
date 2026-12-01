# Rediseño del prototipo de HydroMap

El dashboard empresarial es el punto de entrada. La instalación puede ser una fábrica, un hotel, un hospital, una planta de tratamiento u otro sitio que utilice agua. El acceso muestra infraestructura hídrica empresarial y el eslogan «Gestiona el agua, protege el futuro».

## Navegación

- **General** · Dashboard e Instalaciones.
- **Gestión hídrica** · Consumo de agua, Medidores y Aguas residuales.
- **Gestión ambiental** · Cumplimiento normativo, Alertas e Incidencias.
- **Análisis y documentación** · Reportes y Laboratorios.
- **Servicios avanzados** · HydroMap 3D.
- **Administración** · Usuarios y roles, y Configuración.

Mantén en la barra superior la ruta de navegación, el selector de instalación, el periodo cuando corresponda, las notificaciones, la empresa y el perfil. El selector permite cambiar entre toda la empresa y una instalación.

La implementación visual de esta etapa usa `/prototipo/{sección}` para recorrer estas pantallas, con el dashboard empresarial como entrada. El menú lateral se puede contraer en escritorio y abrir/cerrar en móvil. El contexto superior muestra empresa, instalación, periodo histórico cuando aplica, perfil y un centro de notificaciones con estado de lectura demostrativo. Las opciones de instalación representan únicamente las instalaciones ficticias incluidas aquí; no constituyen una comprobación de autorización ni filtran datos.

El dashboard y las pantallas de Gestión Ambiental y Servicios Avanzados contienen ejemplos visuales ficticios para facilitar la revisión de los recorridos y estados. Los módulos de otras asignaciones no implementan todavía operaciones, persistencia, permisos, descarga de informes ni integraciones. La pantalla HydroMap 3D muestra expresamente el estado cuando el servicio no está habilitado. Las pantallas visuales sirven como referencia para alinear el prototipo en Figma; no actualizan el archivo de Figma automáticamente.

## Recorridos a prototipar

1. **Consumo.** Elegir instalación y medidor, capturar lectura, mostrar el cálculo y actualizar los indicadores. Representar la alerta de consumo inusual cuando corresponda.
2. **Descargas.** Elegir punto de descarga y registrar el resultado de laboratorio. Mostrar la evaluación con su criterio ilustrativo, unidad y estado, incluida la opción pendiente de evaluación.
3. **Atención.** Revisar una alerta, asignar responsable, convertirla en incidencia, registrar la acción correctiva y cerrar el seguimiento.
4. **Reportes.** Elegir el tipo, la instalación y el periodo, consultar la vista previa y simular la exportación a PDF, Excel o CSV.

El dashboard prioriza consumo en m³, costo en MXN, variación, meta y distribución por instalación. Incluye volumen descargado, porcentaje de mediciones evaluadas dentro de los criterios configurados, alertas y próximos muestreos.

## Reutilización de Figma

Mantén el [sistema visual](diseno-visual.md) y reutiliza navegación, tablas, estados, formularios y paneles. Adapta el explorador existente al contexto de una instalación con capas de medidores y descargas. Añade una vista sin servicio contratado con una solicitud de información simulada. Muestra la pestaña Modelo 3D solo en instalaciones con un modelo disponible.

Los límites y resultados del prototipo se etiquetan como ilustrativos. La matriz de evaluación muestra el requisito configurado por punto de descarga. La vista de laboratorios representa estudios, documentación y solicitudes de muestreo. La futura contratación se presenta como propuesta visual.
