# 007 · Cierre y consulta de resultados — Plan

## Enfoque

Implementar en Filament el cierre de calificaciones por curso programado y la aprobación de reaperturas. Reutilizar el cálculo de la 006 para guardar los resultados de cada estudiante al cerrar un curso. Calcular el resumen semestral a partir de esos resultados cuando todos los cursos de la sección estén cerrados.

La implementación sigue [spec.md](spec.md) y [tech-stack.md](../../constitution/tech-stack.md).

## Implementación

1. **Persistencia** — En `database/migrations/` y `app/Models/`, reutilizar la marca de cierre de `cursos_programados` que consulta la 006. Registrar quién realizó el cierre y los créditos usados. Crear `resultados_curso` con el curso programado, la fila del padrón, el nivel final y la nota vigesimal. Exigir una combinación única de curso programado y fila del padrón. Crear `solicitudes_reapertura` con el curso, el estado, los usuarios que solicitan y resuelven, y las fechas de ambas acciones.

2. **Permisos** — Definir en `app/Policies/` las acciones de revisión, cierre, solicitud y aprobación. Reservar la revisión y la consulta del resumen a Secretaría Académica, junto con el cierre y la solicitud de reapertura. Reservar la aprobación al Administrador del Sistema. Aplicar los permisos al ejecutar cada acción en el servidor.

3. **Revisión y cierre** — Implementar `CerrarCursoService` en `app/Services/Academico/`. Dentro de una transacción, tomar el mismo bloqueo del curso que usa la 006 al guardar notas y coordinar la lectura del padrón con las altas y los traslados de la 004. Verificar que la evaluación esté configurada y que todos los estudiantes tengan calificados todos sus criterios. Si falta alguno, identificar al estudiante y al criterio. Si la revisión es correcta, calcular los resultados con `CalcularCalificacionesService`, guardarlos y marcar el curso como cerrado en la misma transacción.

4. **Reapertura** — Implementar `ReaperturaCursoService` en `app/Services/Academico/`. Al solicitar y al aprobar, comprobar que el curso esté cerrado y que su periodo siga activo. Al aprobar, bloquear el curso, comprobar que la solicitud siga pendiente, registrar la decisión y reabrirlo en la misma transacción. Al volver a cerrar, actualizar los resultados con las calificaciones corregidas.

5. **Resumen semestral** — Implementar `CalcularResumenSemestralService` en `app/Services/Academico/`. Consultar los cursos de la sección y sus resultados de cierre en una lectura consistente. Mostrar «Pendiente» si algún curso está abierto o falta un resultado necesario. Con los resultados completos, calcular el puntaje ponderado, los créditos del semestre, el promedio a tres decimales y la condición según el porcentaje de créditos aprobados.

6. **Pantallas** — En `app/Filament/Pages/`, incorporar la revisión por periodo y sección. Mostrar el estado de cada curso, los criterios pendientes y los resultados de los cursos cerrados. Agregar las acciones de cierre y solicitud para Secretaría, y la vista de solicitudes para el Administrador. Desde la misma sección, permitir consultar el resumen semestral por estudiante.

7. **Validación** — Cubrir el cálculo en `tests/Unit/` y el flujo en `tests/Feature/`. Probar el bloqueo del cierre con criterios pendientes, los permisos, la aprobación durante el periodo activo y el paso del resumen a «Pendiente» tras una reapertura. Verificar el recálculo al volver a cerrar y los límites exactos de `75 %` y `100 %`. Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.

## Decisiones

- **Resultados guardados al cierre** — Guardar el nivel, la nota y los créditos usados permite consultar y exportar los mismos valores con los que se cerró el curso.
- **Resumen calculado al consultar** — Obtenerlo de los resultados de cierre permite reflejar una reapertura o un nuevo cierre en la siguiente consulta.
- **Una solicitud pendiente por curso** — Reutilizar la solicitud abierta si Secretaría vuelve a solicitar la reapertura. Registrar quién resuelve y cuándo.
- **Comparación exacta de créditos** — Determinar la condición con el porcentaje antes de redondearlo. Aplicar el redondeo a tres decimales al promedio semestral.

## Riesgos

- **Guardado de notas simultáneo al cierre** — Probar ambos órdenes con dos conexiones a PostgreSQL. Si el guardado termina primero, el cierre debe evaluar las notas recién guardadas. Si el cierre termina primero, el registro pasa a modo de consulta.
- **Periodo desactivado durante la aprobación** — Comprobar que el periodo siga activo dentro de la transacción y verificar que una solicitud pendiente quede sin aprobar si el periodo se desactiva.
- **Resumen desactualizado tras una reapertura** — Probar que una sección consolidada vuelva a «Pendiente» al reabrir uno de sus cursos y que el nuevo cierre incorpore la nota corregida.