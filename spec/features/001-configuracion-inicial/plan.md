# 001 · Configuración inicial — Plan

## Enfoque

Crear una aplicación Laravel en la raíz del repositorio, con un panel Filament y PostgreSQL en Ubuntu sobre WSL 2. Usar las versiones definidas en [tech-stack.md](../../constitution/tech-stack.md) y ejecutar las validaciones en el entorno local.

## Implementación

1. **Verificar el entorno** — Comprobar PHP 8.4, Composer 2, Node.js 24 y npm. Consultar la versión del servidor PostgreSQL con `SHOW server_version;` y verificar que PHP cargue `pdo_pgsql`.
2. **Crear la aplicación** — Inicializar Laravel 13 en la raíz del repositorio. Preparar las dependencias en `composer.json` y `package.json` y versionar `composer.lock` y `package-lock.json`.
3. **Configurar PostgreSQL** — Preparar `sga_tarapoto` para desarrollo y `sga_tarapoto_test` para pruebas. Configurar `DB_CONNECTION=pgsql` en los entornos correspondientes, documentar valores de ejemplo en `.env.example` y generar la clave de la aplicación local.
4. **Aplicar las migraciones** — Ejecutar `php artisan migrate` en la base de desarrollo. Comprobar la conexión con `php artisan db:show` y el esquema con `php artisan migrate:status`.
5. **Preparar el panel** — Configurar Filament 5 con Livewire 4 en `app/Providers/Filament/`. Establecer `/admin`, la marca SGA Tarapoto y el tema base con Tailwind CSS 4.1 y Vite 7. Configurar el idioma `es` y la zona horaria `America/Lima`.
6. **Configurar y ejecutar las comprobaciones** — Preparar Pest 5 en `tests/` y configurar la conexión de pruebas en `phpunit.xml` o `.env.testing`, según corresponda. Verificar las rutas iniciales y ejecutar las pruebas, Pint y la compilación.

## Decisiones

- **PostgreSQL en desarrollo y pruebas** — Ambos entornos usan el mismo motor para comprobar que las migraciones y las consultas funcionen de forma consistente.
- **Panel Filament** — Proporciona la estructura de navegación y la pantalla de acceso institucional desde la configuración inicial.
- **Dependencias versionadas** — Los archivos de bloqueo permiten repetir la instalación con las versiones comprobadas.

## Riesgos

- **Controlador PostgreSQL ausente** — Verificar `pdo_pgsql` en el PHP que ejecuta Artisan antes de configurar la conexión.
- **Pruebas ejecutadas sobre la base de desarrollo** — Confirmar que la conexión efectiva de pruebas apunta a `sga_tarapoto_test` antes de correr la suite.
- **Estilos ausentes en el panel** — Ejecutar la compilación y abrir `/admin/login` para comprobar que carga el tema.