# Rediseño del prototipo de HidroMap

La página pública es el punto de entrada para visitantes. Tras iniciar sesión, la entrada al espacio de trabajo es el dashboard empresarial. La instalación puede ser una fábrica, un hotel, un hospital, una planta de tratamiento u otro sitio que utilice agua. El acceso muestra infraestructura hídrica empresarial y el eslogan «Gestiona el agua, protege el futuro».

## Navegación

El visor HidroMap 3D se abre desde el espacio autenticado cuando hay un modelo disponible para una instalación autorizada.

- **General** · Dashboard e Instalaciones.
- **Gestión hídrica** · Consumo de agua, Medidores y Aguas residuales.
- **Gestión ambiental** · Cumplimiento normativo, Alertas e Incidencias.
- **Análisis y documentación** · Reportes y Laboratorios.
- **Servicios avanzados** · HidroMap 3D.
- **Administración** · Usuarios y roles, y Configuración.

Mantén en la barra superior la ruta de navegación, el selector de instalación, el periodo cuando corresponda, las notificaciones, la empresa y el perfil. El selector permite cambiar entre toda la empresa y una instalación.

La raíz siempre muestra la página pública. El botón «Ingresar al sistema» lleva al formulario de correo y contraseña o abre el dashboard si ya hay una sesión válida. La aplicación usa la única membresía activa o muestra los nombres de las empresas disponibles si la cuenta tiene varias. Las rutas internas requieren autenticación. El menú lateral se puede contraer en escritorio y abrir/cerrar en móvil. Los flujos conectados muestran las instalaciones autorizadas de la organización activa.

El dashboard y las pantallas de Gestión Ambiental y Servicios Avanzados contienen ejemplos visuales ficticios para facilitar la revisión de los recorridos y estados. Los módulos de otras asignaciones no implementan todavía operaciones, persistencia, permisos, descarga de informes ni integraciones. La pantalla HidroMap 3D muestra expresamente el estado cuando el servicio no está habilitado. Las pantallas visuales sirven como referencia para alinear el prototipo en Figma; no actualizan el archivo de Figma automáticamente.

## Recorridos a prototipar

1. **Consumo.** Elegir instalación y medidor, capturar lectura, mostrar el cálculo y actualizar los indicadores. Representar la alerta de consumo inusual cuando corresponda.
2. **Descargas.** Elegir punto de descarga y registrar el resultado de laboratorio. Mostrar la evaluación con su criterio ilustrativo, unidad y estado, incluida la opción pendiente de evaluación.
3. **Atención.** Revisar una alerta, asignar responsable, convertirla en incidencia, registrar la acción correctiva y cerrar el seguimiento.
4. **Reportes.** Elegir el tipo, la instalación y el periodo, consultar la vista previa y simular la exportación a PDF, Excel o CSV.

El dashboard prioriza consumo en m³, costo en MXN, variación, meta y distribución por instalación. Incluye volumen descargado, porcentaje de mediciones evaluadas dentro de los criterios configurados, alertas y próximos muestreos.

## Reutilización de Figma

Mantén el [sistema visual](diseno-visual.md) y reutiliza navegación, tablas, estados, formularios y paneles. Adapta el explorador existente al contexto de una instalación con capas de medidores y descargas. Añade una vista sin servicio contratado con una solicitud de información simulada. Muestra la pestaña Modelo 3D solo en instalaciones con un modelo disponible.

Los límites y resultados del prototipo se etiquetan como ilustrativos. La matriz de evaluación muestra el requisito configurado por punto de descarga. La vista de laboratorios representa estudios, documentación y solicitudes de muestreo. La futura contratación se presenta como propuesta visual.

## Recorrido del integrante 6

- **RF-10.** En Aguas residuales, selecciona una instalación, registra o edita un punto con su destino y parámetros y programa un muestreo. El catálogo resume el volumen, la última medición y los resultados fuera del límite. El calendario también muestra solicitudes de laboratorio pendientes de informe.
- **RF-11.** Registra un resultado con fecha, método, procedencia y evidencia opcional. Intenta capturar pH en mg/L para comprobar el rechazo y vuelve a intentarlo con la opción «adimensional».
- **RF-12.** Registra pH de 8.7 en un punto y verifica el estado pendiente. Después agrega un criterio ilustrativo para ese punto y parámetro, con límites 6 y 9, banda 0.3 y vigencia que incluya la fecha de muestreo. La medición debe cambiar a «Próximo al límite» y conservar la versión aplicada. Las fechas son inclusivas y el formulario rechaza vigencias superpuestas para el mismo punto y parámetro.
- **RF-15.** Agrega un laboratorio con acreditación y alcance, solicita un estudio para un punto y adjunta un PDF de prueba. El historial debe mostrar «Informe recibido» y permitir descargar el archivo.

Los flujos RF-10, RF-11, RF-12 y RF-15 usan PostgreSQL. Abre `/acceso-ambiental` con una cuenta activa de la organización y configura primero un punto de descarga. El selector superior filtra las instalaciones autorizadas. Las evidencias se guardan en almacenamiento privado y se descargan desde el registro que las referencia. Usa datos y archivos ficticios para las pruebas. Consulta la [preparación del entorno](desarrollo-local.md).
