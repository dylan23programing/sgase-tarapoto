# 005 · Competencias y criterios de evaluación — Plan

## Enfoque

Implementar en Filament una página «Mis cursos» para que el docente responsable configure la evaluación de cada curso que tenga asignado. Reutilizar el curso programado de la 004 como vínculo con el docente, la sección y el periodo. Guardar las competencias y los criterios en PostgreSQL para que la 006 pueda asociar cada calificación con su criterio.

La implementación sigue [spec.md](spec.md) y [tech-stack.md](../../constitution/tech-stack.md).

## Implementación

1. **Modelos y migraciones** — Crear los modelos en `app/Models/` y las migraciones en `database/migrations/`.

   | Tabla | Datos y restricciones |
   |---|---|
   | `competencias` | Curso programado y posición del 1 al 3. La posición es única dentro del curso programado. CHECK `posicion BETWEEN 1 AND 3`. |
   | `criterios_evaluacion` | Competencia y posición del 1 al 3. La posición es única dentro de la competencia. CHECK `posicion BETWEEN 1 AND 3`. |
   | `cursos_programados` | Agregar `primera_calificacion_at`, inicialmente vacío, para determinar cuándo se bloquea la configuración. |

   Definir las claves foráneas entre curso programado, competencias y criterios, con borrado en cascada desde el curso programado y desde la competencia.

2. **Permisos** — Agregar en `app/Policies/CursoProgramadoPolicy.php` el método `configurarEvaluacion(User, CursoProgramado)`. Comprobar que el usuario tenga el rol `Docente` y sea el responsable vigente del curso. Aplicar la comprobación al abrir la página y al guardar, incluidas las acciones de Livewire.

3. **Página del docente** — Crear `app/Filament/Pages/MisCursos.php` como un listado simple con acciones de Filament. Mostrar cada asignación por curso, sección y periodo, incluyendo las asignaciones de periodos futuros. Ofrecer la acción «Configurar evaluación» mientras el curso no tenga registrada su primera calificación y permitir consultar la configuración guardada desde ese momento.

4. **Guardado de la configuración** — Implementar `ConfigurarEvaluacionService::configurar(CursoProgramado $curso, array $datos, User $usuario)` en `app/Services/Academico/`. La página obtiene al usuario autenticado y lo pasa como argumento obligatorio. Usar una sola estructura de entrada para las cantidades: número de competencias y arreglo de cantidades de criterios por competencia. Validar que se indiquen de una a tres competencias y exactamente una cantidad de uno a tres criterios para cada una. En una transacción, bloquear la fila del curso programado, aplicar la política al responsable vigente, comprobar que `primera_calificacion_at` esté vacío y generar las posiciones consecutivas desde 1. Actualizar las competencias y los criterios por posición, agregando o retirando las filas según las cantidades elegidas.

5. **Integración con el registro de notas** — Documentar en el plan de la 006 que el guardado de notas debe tomar el mismo bloqueo del curso programado, comprobar que la configuración esté completa y verificar que el criterio pertenezca a ese curso. La 006 registrará `primera_calificacion_at` en la misma transacción que guarda la primera calificación.

6. **Validación** — Probar en `tests/Feature/` los permisos, la configuración de periodos futuros, los límites de cantidad y la configuración independiente de las secciones `A` y `B`. Verificar que el docente entrante pueda abrir la configuración tras una reasignación y que solo pueda editarla antes de la primera nota. Para probar el bloqueo en la 005, preparar un curso con `primera_calificacion_at` registrado. Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.

## Decisiones

- **Configuración vinculada al curso programado** — Cada sección puede usar cantidades distintas. El docente que recibe una reasignación abre la configuración que ya está guardada en ese curso.
- **Filas por competencia y criterio** — Cada criterio tiene un identificador que la 006 puede usar para guardar su calificación. Las cantidades se obtienen de las filas guardadas y las etiquetas se generan a partir de sus posiciones.
- **Fecha de primera calificación por curso** — Esta fecha bloquea la configuración para toda la sección en ese curso. La fecha del padrón de la 004 se usa para decidir si se permite trasladar a un estudiante.
- **Servicio con usuario obligatorio** — `ConfigurarEvaluacionService::configurar(CursoProgramado $curso, array $datos, User $usuario)` recibe al usuario autenticado desde la página. La autorización se reevalúa dentro de la transacción, antes de comprobar `primera_calificacion_at`.
- **Restricciones en PostgreSQL** — `competencias` y `criterios_evaluacion` aplican `CHECK (posicion BETWEEN 1 AND 3)` y unicidad por curso y por competencia, respectivamente. El servicio genera posiciones consecutivas desde 1 y valida la configuración completa.

## Riesgos

- **Formulario abierto durante una reasignación** — Si el responsable cambia antes del guardado, el servicio rechaza la operación porque la política ya no se cumple y devuelve al docente a «Mis cursos».
- **Reducción de cantidades** — Probar que, al pasar de tres competencias a dos o de tres criterios a uno, la consulta muestre exactamente las posiciones guardadas. Si falla el cambio, revertir la operación completa.
- **Primera nota y cambio de configuración simultáneos** — En la 006, probar ambos órdenes de ejecución con dos conexiones a PostgreSQL. Verificar que la nota corresponda a un criterio de la configuración vigente y que la edición se rechace si la nota se guarda primero.