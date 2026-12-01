# Instrucciones para agentes

Aplica a todo el repositorio de HidroMap.

- Lee [la constitución](CONSTITUTION.md) y [el alcance del MVP](docs/mvp.md) antes de cambiar el producto.
- Sigue [la navegación y los flujos del prototipo](docs/prototipo.md). Usa instalaciones como entidad principal y datos ficticios en la demostración y las pruebas. Los flujos de los bloques 1 a 7 usan PostgreSQL en el espacio autenticado.
- Usa las convenciones de Laravel. Mantén controladores pequeños, valida entradas en Form Requests y centraliza autorización en políticas. Extrae lógica de dominio cuando exista una responsabilidad clara.
- Conserva Laravel en la raíz. Usa migraciones, factories y seeders para reproducir el entorno. Usa PostgreSQL en las pruebas que cubran restricciones o consultas de base de datos.
- Deriva la organización del usuario autenticado y aplica su alcance antes de recuperar o modificar datos. Cubre los casos de acceso entre organizaciones y descarga de evidencia.
- Usa nombres técnicos en inglés y etiquetas y mensajes de interfaz en español. Sigue [el sistema visual](docs/diseno-visual.md) y reutiliza los componentes del Figma anterior cuando encajen con los nuevos flujos.
- Usa datos ficticios en seeds y pruebas. Mantén credenciales fuera del repositorio y documenta las variables necesarias en `.env.example`.
- Agrega pruebas de comportamiento para los flujos nuevos, incluidos fallos relevantes. Ejecuta `php artisan test` y revisa formato con Pint cuando estén instalados.
- Actualiza la documentación cuando cambien el alcance, el esquema, la configuración o una decisión de arquitectura. Indica qué verificaste y qué sigue pendiente.
