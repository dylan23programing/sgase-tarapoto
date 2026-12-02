# 006 · Registro y cálculo de calificaciones — Plan

## Enfoque

Ampliar «Mis cursos» en Filament con una matriz de calificaciones por estudiante y criterio. Reutilizar las asignaciones y el padrón de la 004, y la configuración de evaluación de la 005. Guardar las calificaciones en PostgreSQL y centralizar el cálculo en un servicio de Laravel que pueda reutilizarse para el cierre y las exportaciones.

La implementación sigue [spec.md](spec.md) y [tech-stack.md](../../constitution/tech-stack.md).

## Implementación

1. **Modelo y migración** — Crear `CalificacionCriterio` en `app/Models/` y la tabla `calificaciones_criterio` en `database/migrations/`. Vincular cada registro con una fila del padrón y un criterio de evaluación, y exigir que esa combinación sea única. Guardar `nivel`, el usuario que hizo el último cambio y su fecha y hora. Admitir `PI`, `I`, `P`, `L`, `D` y `null`, que representa «Pendiente».

2. **Permisos** — Agregar permisos de consulta y registro en `app/Policies/CursoProgramadoPolicy.php`. El docente responsable vigente puede consultar las notas de sus cursos. El registro y la corrección requieren un periodo activo, un curso abierto y una configuración completa. Comprobar esos requisitos en el servidor al guardar, incluidas las acciones de Livewire.

3. **Cálculo** — Implementar `CalcularCalificacionesService` en `app/Services/Academico/`. Verificar que el estudiante tenga calificados todos los criterios configurados. Cuando esté completo, calcular los promedios y niveles por competencia, obtener `Val` a partir de los valores enteros de esos niveles y aplicar la tabla vigesimal de `spec.md`. Devolver también el nivel final y la condición del curso. Si falta un criterio, devolver el estado «Pendiente» para los resultados de ese estudiante.

4. **Guardado de avances** — Implementar `RegistrarCalificacionesService` en `app/Services/Academico/`. Recibir al docente autenticado y las celdas modificadas. En una transacción, bloquear el curso programado, comprobar el periodo con un bloqueo compartido y bloquear las filas del padrón afectadas. Verificar que cada estudiante pertenezca a la sección y que cada criterio pertenezca a la configuración vigente del curso. Guardar el lote completo, actualizar la trazabilidad de los cambios y registrar en el padrón la primera calificación efectiva de cada estudiante para aplicar la regla de traslado de la 004.

5. **Configuración de evaluación** — Actualizar `ConfigurarEvaluacionService` y la acción de la 005 para determinar el modo de edición según las calificaciones vigentes del curso programado. Comprobarlo bajo el mismo bloqueo de fila que utiliza el guardado de notas. Si quedan cero niveles guardados, habilitar la configuración. Al retirar criterios de la configuración, eliminar sus registros pendientes dentro de la misma transacción y usar una clave foránea restrictiva para proteger las calificaciones asociadas.

6. **Matriz del docente** — Agregar el acceso desde «Mis cursos» y crear la página en `app/Filament/Pages/` con su vista en `resources/views/filament/pages/`. Cargar el padrón en el orden de la 004 y agrupar los selectores por competencia. Agregar «Guardar avances» y actualizar los resultados de los estudiantes afectados tras confirmar el guardado. Mostrar tres columnas de resultado, «Nivel final», «Nota vigesimal» y «Condición». En cursos cerrados o periodos anteriores, mostrar la matriz en modo de consulta.

7. **Validación** — Probar el cálculo en `tests/Unit/` y el flujo en `tests/Feature/`. Cubrir el guardado parcial, las correcciones, el retorno a «Pendiente», la trazabilidad, los permisos y la consulta histórica. Verificar que una nota vigente mantenga bloqueada la configuración y que retirar la última la habilite. Probar la concurrencia entre guardado, reasignación, traslado y cambio de configuración. Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.

## Decisiones

- **Calificación pendiente con último cambio** — Cuando el docente retira un nivel, guardar `null` junto con el usuario y la fecha del cambio. Solo los niveles vigentes cuentan al comprobar si el curso admite reconfiguración.
- **Resultados derivados de las calificaciones guardadas** — Calcularlos al consultar la matriz y después de guardar cambios. La misma lógica produce los resultados por competencia y curso.
- **Comparaciones en décimas enteras** — Representar `Val` redondeado en décimas para aplicar los límites estrictos de la tabla de forma exacta. Por ejemplo, `4.5` da `16`, y `5.0` da `20`.

## Riesgos

- **Asignación o estado desactualizado** — Si el curso fue reasignado, se cerró o su periodo dejó de estar activo mientras el docente editaba, rechazar el lote e indicar el motivo.
- **Primera nota y reconfiguración simultáneas** — Probar ambos órdenes con dos conexiones a PostgreSQL. Si la nota se guarda primero, la configuración queda en consulta. Si la reconfiguración retira el criterio primero, se rechaza el intento de calificarlo.
- **Fallo durante un guardado múltiple** — Forzar un error en una celda del lote y comprobar que la transacción revierte las calificaciones y sus datos de último cambio.