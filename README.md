# SGAC · Sistema de Gestión Académica y Calificaciones — EESPP Tarapoto

Sistema web de calificaciones para la **Escuela de Educación Superior Pedagógica Pública Tarapoto (EESPP Tarapoto)** que reemplaza el registro auxiliar en Excel de los docentes y genera el acta consolidada y la boleta de notas en Excel a partir de las calificaciones cerradas.

## Descripción

- **Docente** — Registra y revisa las calificaciones de los cursos y secciones que tiene asignados.
- **Secretario Académico** — Organiza la información académica, revisa y cierra las calificaciones y emite el acta y la boleta.
- **Administrador del Sistema** — Gestiona las cuentas y sus roles y autoriza la reapertura de calificaciones cerradas.

## Módulos implementados

| Feature | Descripción |
| --- | --- |
| 001 · Configuración inicial | Laravel, panel Filament y conexión con PostgreSQL. |
| 002 · Acceso y usuarios | Ingreso con nombre de usuario y contraseña, roles fijos, bloqueo por intentos fallidos y cambio obligatorio de contraseña temporal. |
| 003 · Estructura académica | Programas de estudio, planes curriculares, cursos y periodos académicos. |
| 004 · Docentes, estudiantes y secciones | Registro de docentes y estudiantes, padrón por sección y asignación docente por curso, sección y periodo. |
| 005 · Competencias y criterios | Configuración de competencias y criterios de evaluación por curso, con bloqueo tras la primera calificación. |
| 006 · Registro y cálculo de calificaciones | Registro y corrección de notas por criterio, cálculo por competencia y curso, y matriz en solo lectura. |
| 007 · Cierre y consulta de resultados | Revisión y cierre de cursos por Secretaría Académica, solicitudes de reapertura y resumen semestral. |
| 008 · Exportaciones institucionales | Acta consolidada por programa, periodo, ciclo y sección, y boleta por estudiante y periodo en Excel. |
| 010 · Asistente de ayuda | Asistente de ayuda con recuperación local de artículos por rol y generación opcional con Gemini. |

## Tecnologías

- **PHP** 8.4 y **Laravel** 13
- **Panel web:** Filament 5 + Livewire 4, servido en `/admin`
- **Frontend:** Tailwind CSS 4 y Vite 7
- **Base de datos:** PostgreSQL 16
- **Permisos:** Spatie Laravel Permission 8
- **Excel:** PhpSpreadsheet 5
- **Pruebas:** Pest 5
- **Estilo:** Laravel Pint

## Requisitos

- PHP 8.4 con las extensiones de Laravel y `pdo_pgsql`
- Composer 2
- Node.js 24 y npm
- PostgreSQL (bases `sga_tarapoto` para desarrollo y `sga_tarapoto_test` para pruebas)

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate

# Configura las credenciales de PostgreSQL en .env (DB_*) y crea la base de datos.
php artisan migrate --seed

npm ci
npm run build
```

El seeder base carga los roles del sistema y el catálogo de cursos reales.

### Crear la cuenta inicial de administrador

```bash
php artisan usuarios:crear-administrador
```

El comando solicita el nombre de usuario y los datos de la persona; asigna el rol **Administrador del Sistema** y una contraseña temporal con cambio obligatorio en el primer ingreso.

## Ejecución en desarrollo

```bash
php artisan serve
```

El panel está disponible en `http://127.0.0.1:8000/admin/login`.

Para compilar recursos en caliente durante el desarrollo:

```bash
npm run dev
```

## Pruebas

Las pruebas usan la base de datos `sga_tarapoto_test` (configurada en `phpunit.xml`).

```bash
php artisan test --compact
```

Para ejecutar solo un módulo:

```bash
php artisan test --compact tests/Feature/GestionAcademica
php artisan test --compact tests/Feature/EstructuraAcademica
php artisan test --compact tests/Feature/Acceso
```

## Estructura del proyecto

```
app/
  Console/Commands/       Comandos de gestión de usuarios administrativos
  Enums/                  Enumeraciones del dominio (roles, escalas, etc.)
  Filament/Pages/         Pantallas propias: escritorio, calificaciones, cierre, ayuda
  Filament/Resources/     Recursos del panel: usuarios, estructura académica, docentes, etc.
  Models/                 Modelos Eloquent
  Policies/               Autorización por rol y recurso
  Services/               Cálculos académicos y exportaciones Excel
database/
  migrations/             Esquema de la base de datos
  seeders/                Roles y catálogo de cursos reales
  data/                   Plantillas y datos fuente
resources/
  plantillas/             Plantillas institucionales de acta y boleta
routes/web.php            Rutas de exportaciones
spec/
  constitution/           Misión, roadmap y stack del proyecto
  features/               Especificaciones, planes y tareas por feature
tests/
  Feature/                Pruebas de funcionalidad por módulo
  Unit/                   Pruebas unitarias
```

## Despliegue

El despliegue previsto es **Laravel Cloud** desde GitHub, con PHP 8.4, PostgreSQL administrado, HTTPS y respaldos de la base de datos.

Configuración recomendada en producción:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con el dominio público
- `DB_SSLMODE=require` y credenciales del PostgreSQL de Laravel Cloud
- Compilación: `composer install --no-dev`, `npm ci`, `npm run build`
- Migraciones: `php artisan migrate --force`
- `APP_KEY` y claves de IA generadas en el entorno, nunca en el repositorio

La especificación completa del proyecto está en [`spec/README.md`](spec/README.md) y el avance por feature en [`spec/constitution/roadmap.md`](spec/constitution/roadmap.md).
