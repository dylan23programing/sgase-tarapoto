# 001 · Configuración inicial

**Estado:** implementada — validada con PostgreSQL 16.15

## Qué hace

Permite al equipo iniciar en local el sistema de calificaciones de la EESPP Tarapoto, abrir el panel institucional y ejecutar las comprobaciones base en un entorno de pruebas separado.

## Por qué

Una configuración reproducible permite que el equipo instale el proyecto y compruebe el arranque, la conexión a la base de datos y la compilación de la interfaz desde una copia limpia.

## Criterios de aceptación

- [x] `composer install` y `npm ci` completan la instalación a partir de los archivos de bloqueo.
- [x] La aplicación responde en `/` y la pantalla de acceso al panel carga sus estilos en `/admin/login`.
- [x] Una visita a `/admin` sin sesión redirige a la pantalla de acceso.
- [x] Laravel se conecta a `sga_tarapoto` en PostgreSQL y las migraciones iniciales figuran como aplicadas.
- [x] La suite base pasa con `php artisan test --compact` usando `sga_tarapoto_test` en PostgreSQL.
- [x] `vendor/bin/pint --test` aprueba la revisión de formato.
- [x] `npm run build` genera los recursos frontend de producción.

> **Validación:** la conexión, las migraciones y la suite base se comprobaron con PostgreSQL 16.15 en las bases `sga_tarapoto` y `sga_tarapoto_test`.

## Fuera de alcance

La entrega se limita a preparar y validar el entorno local, el panel base y las bases de desarrollo y pruebas.