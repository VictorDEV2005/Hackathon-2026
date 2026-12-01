# Sistema visual de HidroMap

[Componentes y muestras en Figma](https://www.figma.com/design/VQlOBasDsCH9YjVkBByL7q/?node-id=40-2)

## Paleta institucional

- **Azul profundo** `#123B59` · Navegación lateral, encabezados y superficies de marca.
- **Turquesa hídrico** `#1EA19A` · Acciones, selección y controles activos.
- **Verde sostenible** `#6BC075` · Indicadores positivos y sostenibilidad.
- **Blanco puro** `#FFFFFF` · Superficies principales, formularios y paneles.
- **Gris muy claro** `#F4F6F8` · Fondo del área de trabajo y secciones secundarias.
- **Gris pizarra** `#333F48` · Texto general y descripciones.

El degradado tecnológico va de `#123B59` a `#1EA19A`. El ecológico va de `#1EA19A` a `#6BC075`. Úsalos en superficies puntuales de marca y conserva fondos sólidos para mapas, tablas y paneles de trabajo.

Reserva amarillo para **Observación**, naranja para **Alto** y rojo para **Crítico**. Usa los valores de las variables `riesgo/amarillo`, `riesgo/naranja` y `riesgo/rojo` del archivo de Figma. Indica la gravedad con texto en alertas y leyendas. Mantén el estado de verificación como dato aparte para distinguir una anomalía de una contaminación confirmada.

## Tipografía, iconos y composición

- **Inter** con 30 px y negrita para el título de pantalla, 20 px y seminegrita para títulos de sección, 14 px para texto de interfaz y 12 px para etiquetas y metadatos.
- **Lucide** para navegación, acciones y controles del visor. Añade un nombre accesible a los botones que solo muestran un icono.
- **Espaciado** de 4, 8, 12, 16, 24, 32 y 48 px. Usa bordes ligeramente redondeados, sombras sutiles y separadores discretos.
- **Escritorio** con referencia de 1440 × 900 px. Mantén el menú lateral colapsable, una barra superior con el contexto de la pantalla y un área de trabajo clara. En el visor, prioriza el mapa entre el panel de capas y el panel de detalle.
- **Contenido** en español, con fotografías aéreas, mapas geoespaciales y gráficas cuando aporten contexto al seguimiento ambiental.

## Aplicación en Blade

Centraliza los colores como propiedades personalizadas de CSS cuando se inicialice la interfaz. Reutiliza estilos y componentes Blade para botones, campos, tablas, tarjetas, indicadores, modales y navegación. Mantén una convención visual común para marcadores, polígonos y controles del visor.

Verifica el contraste del texto sobre cada superficie, conserva un foco de teclado visible y acompaña los estados basados en color con etiquetas o símbolos. En las capas del mapa, usa una leyenda visible y polígonos semitransparentes para conservar la lectura del terreno.

El acceso separa la identidad de HidroMap del formulario y apila ambos bloques en pantallas estrechas. El dashboard mantiene los indicadores principales visibles y reúne las tendencias por intervalo en un panel. Las tablas anchas se desplazan dentro de su tarjeta. En móvil, el menú lateral puede cerrarse con Escape o al pulsar fuera.

Las gráficas de consumo muestran una escala en m³. La comparación usa dos series identificadas por periodo y conserva una tabla de valores exactos. Los intervalos sin lecturas se omiten como barras y se identifican como «Sin datos» en el detalle.
