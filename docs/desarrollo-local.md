# Desarrollo local

## Requisitos

Usa PHP 8.3 o posterior con `pdo_pgsql`, Composer, Node.js 20.19 o 22.12 en adelante según los requisitos de Vite, npm y PostgreSQL. La base del proyecto se generó con Laravel 13 y PHP 8.4.

En el equipo de arranque, PHP y Composer están instalados fuera del `PATH`. Para habilitarlos en la terminal actual:

```powershell
$env:Path = "C:\php\php-8.4.26-Win32-vs17-x64;C:\composer;$env:Path"
```

## Abrir el prototipo local

Desde la raíz, instala las dependencias y genera una clave de aplicación. Copia `.env.example` solo en la primera instalación.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run start
```

`npm run start` compila los estilos y scripts antes de iniciar Laravel en el puerto 8000. Deja esa terminal abierta. En una instalación local visita `http://127.0.0.1:8000`; en VS Code remoto abre el puerto 8000 desde **Ports** y usa la URL reenviada, no `localhost` del navegador. Los assets se sirven desde la misma aplicación. Para recarga en vivo al editar CSS o JavaScript, ejecuta `npm run dev` en otra terminal.

## Configurar PostgreSQL

Crea una base `hydromap` y una cuenta local con permisos sobre ella. Una vez que el scaffold esté integrado, copia `.env.example` a `.env` y configura la conexión.

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hydromap
DB_SCHEMA=public
DB_USERNAME=hydromap_app
DB_PASSWORD=
```

Configura la contraseña local en `.env`. Si `php -m` no muestra `pdo_pgsql`, habilita la extensión en el archivo que indica `php --ini`. Para pruebas de integración, crea una base separada y configura `.env.testing` con `DB_CONNECTION=pgsql`. Comprueba el nombre de la base antes de ejecutar pruebas que reconstruyan el esquema.

## Usar GitHub Codespaces con Supabase

Abre el Codespace de la rama `DevOps` para probar la versión integrada. Desde la raíz, comprueba que `php --ri pdo_pgsql` muestre el controlador y ejecuta `composer install` y `npm ci`. Si todavía no existe `.env`, cópialo una vez con `cp .env.example .env` y ejecuta `php artisan key:generate`.

Configura el host, puerto, usuario y contraseña del pooler de Supabase en el `.env` privado del Codespace. Conserva estos valores:

```dotenv
DB_CONNECTION=pgsql
DB_DATABASE=postgres
DB_SCHEMA=hydromap
DB_SSLMODE=require
```

La base se llama `postgres` y el esquema de la aplicación se llama `hydromap`. Si hay una variable `DB_URL`, Laravel puede tomar la base de esa URL. Comprueba la configuración antes de iniciar la aplicación:

```bash
php artisan config:clear
php artisan hidromap:check-database
npm run start
```

La comprobación es de solo lectura y confirma la presencia de `users` y `organization_user` en el esquema activo. Para la base de Supabase que ya contiene los datos de HidroMap, este recorrido no requiere migraciones. Abre el puerto 8000 desde **Ports** y usa la URL reenviada.

## Iniciar y verificar

Para validar una compilación de producción desde la raíz:

```powershell
php artisan migrate
npm run build
php artisan serve
```

Si todavía no hay un archivo `package-lock.json` al inicializar el proyecto, ejecuta `npm install` una vez y guarda el archivo generado.

```powershell
php artisan test
vendor\bin\pint.bat --test
npm run build
```

Considera completado el primer hito cuando la aplicación abra localmente, las migraciones se apliquen a PostgreSQL y el flujo básico de pruebas pase.

## Cargar un modelo de HidroMap 3D

Usa un GLB 2.0 con sus recursos incorporados. Para registrar el modelo demo de Planta Norte, con la base y los datos de demostración configurados, ejecuta:

```bash
php artisan hidromap:import-model /ruta/Presa-compacta.glb demo-horizonte NORTE
npm run build
```

El comando guarda el GLB en almacenamiento privado y lo vincula al levantamiento de esa instalación. Si vuelves a importar el mismo archivo, reutiliza el registro existente. La fecha registrada corresponde a la importación. Cada entorno que use el disco local, incluido Codespaces, necesita su propia copia del archivo. El visor comprueba la suscripción 3D y el alcance de la instalación antes de servir el modelo.

Para el archivo de demostración se redujo la malla y se comprimió con Draco. Las medidas y la georreferenciación del sitio requieren datos adicionales del levantamiento.

## Cargar datos de ejemplo

Con PostgreSQL configurado y las migraciones aplicadas, ejecuta este seeder explícitamente en el entorno de demostración:

```powershell
php artisan db:seed --class=HidroMapDemoSeeder
```

El seeder carga dos empresas ficticias, tres membresías, tres instalaciones, tres medidores, nueve lecturas y dos suscripciones con importes ilustrativos en MXN. Se puede ejecutar nuevamente sin duplicar los registros. Las cuentas usan correos reservados y contraseñas aleatorias. Los datos pueden revisarse en PostgreSQL mientras se implementan las interfaces.

- **Básico · Claragua.** Administrador \`claragua@hidromap-demo.example\`.
- **Plan 2 · Grupo Horizonte.** Administrador \`admin@hidromap-demo.example\` y operador \`operador@hidromap-demo.example\`.

Consulta el plan en **Configuración**. Los administradores con alcance total gestionan membresías en **Usuarios y roles**.

Con esas cuentas y empresas preparadas, ejecuta `php artisan db:seed --class=HidroMapScenarioSeeder` para cargar puntos de descarga, criterios ficticios, mediciones, estudios, alertas, incidencias, facturas y reportes descargables. El escenario usa noviembre de 2026 para mediciones y reportes. Es reproducible y conserva las filas existentes. Los modelos 3D se cargan desde su archivo con el comando de importación de la sección correspondiente.

## Probar los flujos ambientales

1. Aplica `php artisan migrate` y recompila con `npm run build`.
2. Abre `/acceso-ambiental` con una cuenta activa. En un entorno de demostración puedes asignar una contraseña a la cuenta ficticia sembrada con PowerShell.

   ```powershell
   $env:HIDROMAP_DEMO_PASSWORD = Read-Host -MaskInput "Contraseña para la cuenta ficticia"
   try {
       php artisan tinker --execute="\App\Models\User::where('email', 'admin@hidromap-demo.example')->firstOrFail()->update(['password' => getenv('HIDROMAP_DEMO_PASSWORD')]);"
   } finally {
       Remove-Item Env:HIDROMAP_DEMO_PASSWORD
   }
   ```

3. Sigue el [recorrido ambiental](prototipo.md#recorrido-del-integrante-6) y recarga la página para verificar que los datos siguen disponibles.

Para la prueba de integración, configura una base o esquema de pruebas separado con PostgreSQL y ejecuta `php artisan migrate --env=testing`. Activa `HYDROMAP_PG_TESTS=true` en ese entorno antes de `php artisan test`. La prueba usa registros ficticios y revierte sus cambios en la base.

## Probar el espacio autenticado

- Inicia sesión en `/acceso-ambiental`. El dashboard muestra la empresa y el alcance de la membresía. Usa el selector de instalación y mes para consultar datos históricos.
- Registra una instalación y un medidor manual acumulativo. Captura 4820 como línea base y 4885 en una fecha posterior del mismo mes. Configura una tarifa de 20 MXN/m³ con vigencia que incluya la segunda fecha. El dashboard debe mostrar 65 m³ y un costo de 1 300 MXN.
- Genera un resumen en Reportes y descárgalo desde el historial. La exportación Excel requiere la extensión `zip` de PHP.
- Ejecuta `php artisan hidromap:evaluate-alerts` para evaluar reglas al momento, o mantén `php artisan schedule:work` en desarrollo. En un despliegue programa `php artisan schedule:run` cada minuto para que las reglas se evalúen cada hora.
- Para que lleguen invitaciones y enlaces de restablecimiento, configura `APP_URL` y un proveedor de correo mediante las variables `MAIL_*` de `.env.example`. El transporte `log` sirve para pruebas locales.

## Simular lecturas IoT

Desde la raíz, con PostgreSQL conectado y los datos de ejemplo cargados:

```powershell
php artisan hidromap:simulate-meter --dry-run --count=3 --interval=1
php artisan hidromap:simulate-meter --interval=5 --count=0
```

El primer comando muestra tres lecturas sin guardarlas. El segundo guarda una lectura cada cinco segundos hasta presionar **Ctrl+C**. Si omites `--count`, se generan diez lecturas. Si el controlador de PostgreSQL está deshabilitado, usa `php -d extension=pdo_pgsql artisan …`.

El medidor inicial corresponde a `demo-horizonte`, instalación `NORTE`, código `MED-001`. Usa `--company`, `--facility` y `--meter` para elegir otro medidor de las empresas de ejemplo. `--spike-every=0` desactiva los picos. El simulador guarda lecturas automáticas directamente en PostgreSQL y deja los picos identificados en sus notas. Las pantallas actuales siguen mostrando sus datos de demostración.

Para consultar los envíos en el SQL Editor de Supabase:

```sql
SELECT read_at, meter_id, reading_value, consumption_m3, notes
FROM hydromap.meter_readings
WHERE external_event_id LIKE 'sim-iot-%'
ORDER BY read_at DESC
LIMIT 20;
```

Para cargar además los medidores de prototipo MED-001 (Planta Norte), MED-021 (Planta Bajío) y MED-034 (Centro Logístico) de Grupo Horizonte, con lecturas de octubre y noviembre de 2026, ejecuta `php artisan db:seed --class=MeterDemoSeeder`. El seeder llama primero a `HidroMapDemoSeeder`, reemplaza las lecturas de esos tres medidores y se puede repetir. Las horas locales se convierten a UTC con la zona horaria de la organización.
