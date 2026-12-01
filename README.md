# HidroMap · Hackathon 2026

Plataforma empresarial de gestión hídrica para controlar el consumo y su costo, monitorear aguas residuales, dar seguimiento a requisitos ambientales y generar reportes. El proyecto se alinea con el ODS 6. HidroMap 3D amplía el producto como servicio opcional.

[Prototipo anterior de HidroMap en Figma](https://www.figma.com/design/VQlOBasDsCH9YjVkBByL7q/?node-id=38-268)

## Punto de partida

El repositorio contiene una base Laravel con un catálogo de presas de demostración del enfoque anterior. La siguiente etapa del producto es un prototipo visual navegable centrado en instalaciones, consumo y medidores.

- [Constitución](CONSTITUTION.md)
- [Instrucciones para agentes](AGENTS.md)
- [Alcance y prioridades del MVP](docs/mvp.md)
- [Requerimientos funcionales](docs/requerimientos-funcionales.md)
- [Especificación y plan de trabajo de la V1](docs/specs/001-gestion-hidrica/spec.md)
- [Navegación y flujos del prototipo](docs/prototipo.md)
- [Arquitectura y modelo de datos](docs/arquitectura.md)
- [Paleta y sistema visual](docs/diseno-visual.md)
- [Configuración local y verificación](docs/desarrollo-local.md)
- [Arranque en GitHub Codespaces con Supabase](docs/desarrollo-local.md#usar-github-codespaces-con-supabase)

## Stack

PHP con Laravel, PostgreSQL, Blade y Vite para la futura implementación. El prototipo de esta etapa usa datos ficticios coherentes.

## Iniciar la aplicación

Con las dependencias de PHP y Node instaladas y `.env` configurado con una clave de aplicación, ejecuta desde la raíz:

```bash
npm run start
```

Este comando compila los estilos y scripts y luego inicia Laravel en el puerto 8000; deja la terminal abierta. En una instalación local visita `http://127.0.0.1:8000`; en VS Code remoto abre el puerto 8000 desde la pestaña **Ports** y usa la URL reenviada. Si editas CSS o JavaScript y quieres recarga en vivo, ejecuta `npm run dev` en otra terminal en lugar de `npm run start`.

## Flujo de ramas

- `main` es la rama predeterminada y recibe las versiones listas desde `DevOps`.
- `DevOps` es la rama de integración y recibe los PR de las ramas de trabajo.
- Crea cada rama de trabajo desde `origin/DevOps` actualizado. Al abrir un PR de trabajo en GitHub, elige `DevOps` como rama base.
