# Desarrollo local

## Requisitos

Usa PHP 8.3 o posterior con `pdo_pgsql`, Composer, Node.js con npm y una instancia local o de desarrollo de PostgreSQL. La base del proyecto se generó con Laravel 13 y PHP 8.4.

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
DB_USERNAME=hydromap_app
DB_PASSWORD=
```

Configura la contraseña local en `.env`. Si `php -m` no muestra `pdo_pgsql`, habilita la extensión en el archivo que indica `php --ini`. Para pruebas de integración, crea una base separada y configura `.env.testing` con `DB_CONNECTION=pgsql`. Comprueba el nombre de la base antes de ejecutar pruebas que reconstruyan el esquema.

## Iniciar y verificar

Para validar una compilación de producción desde la raíz:

```powershell
php artisan migrate
npm run build
php artisan serve
```

Si todavía no hay un archivo `package-lock.json` al inicializar el proyecto, ejecuta `npm install` una vez y guarda el archivo generado. Ejecuta `php artisan db:seed` cuando existan los datos de demostración.

```powershell
php artisan test
vendor\bin\pint.bat --test
npm run build
```

Considera completado el primer hito cuando la aplicación abra localmente, las migraciones se apliquen a PostgreSQL y el flujo básico de pruebas pase.
