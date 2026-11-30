# Tareas 001 · Gestión hídrica por instalación

[Especificación](spec.md) · [Plan](plan.md) · [Guía de aceptación](quickstart.md)

Marca una tarea al verificar su resultado. Las referencias entre paréntesis indican dependencias o historias cubiertas.

## 1 · Base y decisiones

- [ ] **T-001** Cerrar la matriz de permisos e instalaciones. Registrar las acciones por rol y los estados de cuenta.
- [ ] **T-002** Acordar reglas de primera lectura, duplicados, fechas, reinicios, redondeo, vigencias y proyección. Documentar ejemplos límite.
- [ ] **T-003** Configurar PostgreSQL para desarrollo y una base aislada para pruebas. Verificar conexión, migraciones y suite de base. [Guía local](../../desarrollo-local.md)

## 2 · Acceso e instalaciones

- [ ] **T-004** Crear migraciones y modelos de organizaciones, membresías, instalaciones, áreas y asignaciones. Añadir factories y semillas para dos organizaciones. (T-001, T-003 · HU-01)
- [ ] **T-005** Implementar acceso, cierre, recuperación, invitaciones, roles y desactivación. Probar credenciales válidas e inválidas, cuenta inactiva y acceso cruzado. (T-004 · HU-01)
- [ ] **T-006** Implementar catálogo, registro, edición y ficha de instalaciones, con selector de alcance y periodo. Probar tarjetas, tabla, instalación vacía y acceso directo fuera de alcance. (T-004, T-005 · HU-01)

## 3 · Medidores y lecturas

- [ ] **T-007** Crear modelos y migraciones de medidores y lecturas, restricciones de unicidad y relación con área e instalación. Añadir historial de ejemplo. (T-002, T-004 · HU-02)
- [ ] **T-008** Implementar listado, registro, edición y ficha del medidor con historial y gráfica. Verificar el alcance en todas las rutas. (T-006, T-007 · HU-02)
- [ ] **T-009** Implementar captura manual, vista previa, cálculo transaccional y evidencia privada. Probar línea base, delta, valores inválidos, dos capturas simultáneas y descarga no autorizada. (T-005, T-007, T-008 · HU-02)

## 4 · Indicadores y reportes

- [ ] **T-010** Implementar configuración de metas y tarifas con vigencia. Probar periodos sin configuración y permisos de edición. (T-002, T-006 · HU-03)
- [ ] **T-011** Implementar agregación por alcance, periodo, instalación y área. Probar costo, variación, meta y consistencia de totales. (T-009, T-010 · HU-03)
- [ ] **T-012** Construir dashboard y vista de consumo con gráficas, filtros, proyección y estados vacíos. Verificar actualización tras una lectura. (T-011 · HU-03)
- [ ] **T-013** Implementar filtros, vista previa e historial de reportes. Verificar concordancia con el dashboard y autorización por reporte. (T-005, T-011 · HU-04)
- [ ] **T-014** Implementar exportaciones PDF, Excel y CSV. Probar formatos, filtros y autorización al descargar. (T-013 · HU-04)

## 5 · Entrega

- [ ] **T-015** Completar datos de demostración y ejecutar la guía de aceptación en una base aislada. Verificar pruebas, Pint y compilación. (T-012, T-014)
- [ ] **T-016** Actualizar README y guía local al cambiar la entrada empresarial. Confirmar la rama remota `develop` y preparar la integración `desarrollo` → `develop`. (T-015)
