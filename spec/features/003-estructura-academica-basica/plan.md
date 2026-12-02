# 003 · Estructura académica básica — Plan

## Enfoque

Implementar la gestión de programas de estudio, planes curriculares, cursos y periodos académicos en el panel Filament 5. Usar Laravel 13 para las relaciones, validaciones y permisos, y PostgreSQL para garantizar que cada programa tenga como máximo un plan vigente y que la institución tenga como máximo un periodo activo.

La implementación sigue [spec.md](spec.md) y [tech-stack.md](../../constitution/tech-stack.md). Los servicios de cambios de estado se ubican en `app/Services/Academico/`, según la constitución.

## Implementación

1. **Modelos y migraciones** — Crear los modelos en `app/Models/` y las tablas en `database/migrations/`.

   | Tabla | Datos principales | Restricciones |
   |---|---|---|
   | `programas_estudio` | Nombre del programa. | Nombre obligatorio, máximo 150 caracteres y único sin distinguir mayúsculas. |
   | `planes_curriculares` | Programa, nombre del plan e indicador `vigente`. | Nombre obligatorio, máximo 150 caracteres y único por programa sin distinguir mayúsculas. `vigente` inicia en `false`. Índice único parcial sobre `programa_estudio_id` para los planes vigentes. |
   | `cursos` | Plan curricular, nombre del curso, ciclo y créditos. | Nombre obligatorio, máximo 150 caracteres y único por plan sin distinguir mayúsculas. `ciclo` entero de 1 a 10. `creditos` entero de 1 a 30. |
   | `periodos_academicos` | Identificador, fecha de inicio, fecha de fin e indicador `activo`. | Identificador único con formato `YYYY-I` o `YYYY-II`, en mayúsculas. `activo` inicia en `false`. Índice único parcial sobre `activo` para los periodos activos. |

   Definir claves foráneas con `restrictOnDelete()` para vincular cada plan a su programa y cada curso a su plan, y agregar índices a las claves foráneas. Crear un enum `App\Enums\Ciclo` con los valores 1 a 10 y sus etiquetas romanas I a X. Los modelos usan `#[Fillable]`, casts de booleanos, enteros y fechas, y las relaciones `programa->planes`, `plan->cursos` y sus inversas.

2. **Índices parciales y de expresión** — Crear con `DB::statement` los índices que el schema builder de Laravel 13 no admite: el índice único parcial de planes vigentes por programa, el índice único parcial de periodos activos y los índices únicos de nombres sin distinguir mayúsculas. En `down()`, eliminarlos con `DROP INDEX IF EXISTS`. Verificar que las migraciones suban y bajen correctamente en PostgreSQL.

3. **Validación y restricciones** — Validar en los formularios de Filament y reforzar en la base de datos:
   - Programa: nombre obligatorio, máximo 150 caracteres y único sin distinguir mayúsculas.
   - Plan: nombre obligatorio, máximo 150 caracteres y único dentro del programa sin distinguir mayúsculas. El programa solo puede cambiarse mientras el plan no tenga cursos ni secciones; el formulario rechaza el cambio y conserva la asociación original.
   - Curso: nombre obligatorio, máximo 150 caracteres, único dentro del plan sin distinguir mayúsculas; ciclo entero entre 1 y 10; créditos enteros entre 1 y 30.
   - Periodo: identificador obligatorio con expresión regular `^\d{4}-(I|II)$`, normalizado a mayúsculas y único; fechas de inicio y fin obligatorias; `fecha_fin` con `after_or_equal` respecto de `fecha_inicio`.
   - Recortar espacios en nombres e identificadores antes de validar y guardar.

4. **Permisos** — Agregar `esSecretarioAcademico()` al modelo `User`, junto a `esAdministrador()`. Crear `ProgramaEstudioPolicy`, `PlanCurricularPolicy`, `CursoPolicy` y `PeriodoAcademicoPolicy` en `app/Policies/`. Autorizar `viewAny`, `view`, `create` y `update` solo al Secretario Académico; denegar `delete`, `restore` y `forceDelete`; y crear las acciones `marcarVigente` y `activar` solo para Secretario. Comprobar el permiso también dentro de las acciones personalizadas de Filament, además de `visible()`, para que una acción de Livewire no pueda ejecutarse sin autorización.

5. **Vigencia y activación** — Implementar los servicios en `app/Services/Academico/`:
   - `PlanCurricularService::marcarVigente(PlanCurricular $plan): void` abre una transacción, bloquea con `lockForUpdate()` la fila del programa, retorna sin cambios si el plan ya está vigente, retira la marca del plan vigente anterior del mismo programa y marca el elegido. Si PostgreSQL rechaza la operación por el índice único, revierte la transacción y lanza una excepción de validación con un mensaje para actualizar el listado y reintentar.
   - `PeriodoAcademicoService::activar(PeriodoAcademico $periodo): void` abre una transacción, serializa la operación con `pg_advisory_xact_lock` o el bloqueo de la fila activa, retorna sin cambios si el periodo ya está activo, retira la marca del periodo anterior y activa el elegido. Aplica el mismo tratamiento de conflicto de unicidad.
   - Conservar los registros y sus relaciones. No eliminar planes, cursos ni periodos anteriores.

6. **Pantallas del panel** — Crear los recursos en `app/Filament/Resources/`:
   - `ProgramaEstudioResource`: listado, alta, edición y consulta. Incluir un gestor de relaciones de planes que muestre el nombre, el indicador de vigente y el acceso a la ficha del plan. Agregar la acción «Marcar como vigente» con confirmación y autorización.
   - `PlanCurricularResource`: listado, alta, edición y consulta. Incluir un gestor de relaciones de cursos que muestre nombre, ciclo en romano y créditos. El formulario del curso no expone el plan; el alta desde la ficha del plan fija `plan_curricular_id` con el plan de la ficha y la edición solo permite cursos de ese plan.
   - `PeriodoAcademicoResource`: listado, alta, edición y consulta, ordenado por fecha de inicio descendente. Mostrar el indicador de activo y agregar la acción «Activar periodo» con confirmación y autorización.
   - Usar el grupo de navegación «Estructura académica», etiquetas y mensajes en español. No incluir acciones de borrado ni de borrado masivo. Ocultar el módulo a los roles distintos de Secretaría mediante las políticas.

7. **Factories y seeders** — Crear `ProgramaEstudioFactory`, `PlanCurricularFactory`, `CursoFactory` y `PeriodoAcademicoFactory`, con estados útiles como `vigente()`, `activo()` y cursos asociados. Crear un `EstructuraAcademicaSeeder` con datos de ejemplo para desarrollo local; no incluirlo en `DatabaseSeeder` de producción. Usar las factories en las pruebas.

8. **Pruebas** — Cubrir en `tests/Feature/`:
   - Acceso y permisos por rol para consultar, crear, editar, marcar vigencia y activar, incluidas URLs directas y acciones de Livewire.
   - Alta y edición de programas, planes, cursos y periodos; relaciones; unicidad de nombres sin distinguir mayúsculas; formato y unicidad del identificador de periodo; validación de fechas.
   - Cambio de programa de un plan: se permite sin cursos ni secciones; se rechaza con cursos o con secciones y se conserva la asociación original.
   - Un solo plan vigente por programa; otros programas no se afectan; el plan anterior y sus cursos, ciclos y créditos se conservan; la operación es idempotente.
   - Un solo periodo activo; se puede preparar un periodo futuro mientras el actual sigue activo; el periodo anterior se conserva; la operación es idempotente.
   - Restricciones de PostgreSQL: dos planes vigentes en el mismo programa y dos periodos activos son rechazados; dos planes vigentes en programas distintos son admitidos.
   - Rollback: forzar un fallo durante un cambio de estado y comprobar que la marca anterior se conserva.
   - Si la prueba de concurrencia con dos conexiones resulta estable, incluirla; en caso contrario, dejar documentada la verificación de las restricciones de PostgreSQL y del rollback transaccional.
   - Ejecutar `php artisan test --compact` contra PostgreSQL de pruebas, `vendor/bin/pint --format agent` y `npm run build`.

## Decisiones

- **Acceso exclusivo de Secretaría Académica** — El módulo completo se reserva al Secretario Académico; el Administrador del Sistema y el Docente no pueden consultarlo ni modificarlo.
- **Sin eliminación** — No se implementan acciones de borrado. Las políticas las deniegan y las claves foráneas con `restrictOnDelete()` protegen el historial.
- **Ciclo en romano, almacenado como entero** — El formulario y los listados muestran I a X; la base guarda 1 a 10 para ordenar y filtrar.
- **Créditos enteros** — Se guardan como enteros entre 1 y 30, coherentes con un programa de diez semestres.
- **Identificador de periodo** — Se guarda en mayúsculas con formato `YYYY-I` o `YYYY-II`, único.
- **Unicidad de nombres** — Programa único; plan único por programa; curso único por plan, sin distinguir mayúsculas.
- **Índices parciales con SQL** — Laravel 13 no expone índices únicos parciales en el schema builder; se crean con `DB::statement` y se eliminan explícitamente en `down()`.
- **Cambios de estado transaccionales e idempotentes** — Marcar el mismo plan o activar el mismo periodo no altera el resultado.
- **Servicios en `app/Services/Academico/`** — Ubicación definida por la constitución, con un servicio por operación de estado.

## Riesgos

- **Cambios simultáneos** — Si el índice rechaza una operación concurrente, revertir la transacción e informar al Secretario Académico para que actualice el listado antes de reintentar.
- **Curso asociado al plan equivocado** — Tomar el plan de la ficha desde la que se registra el curso, no exponer el plan en el formulario y limitar las ediciones a los cursos de ese plan.
- **Fallo durante un cambio de estado** — Probar que, si falla la activación del nuevo registro, la transacción conserva la marca anterior.
- **Unicidad sensible a mayúsculas** — Usar índices funcionales sobre `lower(nombre)` y validaciones equivalentes para evitar duplicados como «Matemática» y «matemática».
- **Migraciones parciales** — Verificar que los índices SQL suban y bajen correctamente en PostgreSQL antes de ejecutar la suite.
- **Prueba de concurrencia frágil** — Priorizar la verificación de las restricciones de PostgreSQL y del rollback; agregar la prueba de dos conexiones solo si es estable en la base de pruebas.
