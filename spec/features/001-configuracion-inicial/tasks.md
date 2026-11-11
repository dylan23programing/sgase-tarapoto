# 001 · Configuración inicial — Tareas

- [x] Verificar PHP, Composer, Node.js y npm en WSL 2.
- [x] Registrar la versión del servidor PostgreSQL (16.15) y comprobar que PHP cargue `pdo_pgsql`.
- [x] Crear la aplicación Laravel 13 en la raíz del repositorio.
- [x] Instalar las dependencias y versionar `composer.lock` y `package-lock.json`.
- [x] Preparar el rol y las bases PostgreSQL `sga_tarapoto` y `sga_tarapoto_test`.
- [x] Configurar `DB_CONNECTION=pgsql` en `.env`, `.env.example` y `phpunit.xml`.
- [x] Configurar la clave de la aplicación y los valores de ejemplo de `.env.example`.
- [x] Aplicar las migraciones iniciales en PostgreSQL y verificar la conexión y el esquema.
- [x] Configurar el panel Filament en `/admin` y compilar su tema.
- [x] Configurar Pest 5 para usar `sga_tarapoto_test` en PostgreSQL.
- [x] Verificar que `/` y `/admin/login` carguen y que `/admin` redirija al visitante sin sesión.
- [x] Ejecutar `php artisan test --compact`.
- [x] Ejecutar `vendor/bin/pint --test`.
- [x] Ejecutar `npm run build`.
- [x] Validar los criterios de aceptación de `spec.md`.
- [x] Mover la feature a **Hecho ✅** en `../../constitution/roadmap.md`.
