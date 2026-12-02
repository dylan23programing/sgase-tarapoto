# 007 · Cierre y consulta de resultados — Tareas

## Datos y permisos

- [x] Reutilizar la marca de cierre de `cursos_programados` que consulta la 006. Registrar quién cerró el curso y los créditos usados en el cierre.
- [x] Crear `resultados_curso` con el nivel final y la nota vigesimal de cada estudiante. Exigir una combinación única de curso programado y fila del padrón.
- [x] Crear `solicitudes_reapertura` con el curso programado, el estado, los usuarios que solicitan y resuelven, y las fechas de ambas acciones.
- [x] Autorizar en el servidor la revisión, el cierre, la solicitud y la consulta del resumen a Secretaría Académica. Reservar la aprobación de reaperturas al Administrador del Sistema.

## Cierre y reapertura

- [x] Implementar `CerrarCursoService` en `app/Services/Academico/`. Tomar el mismo bloqueo del curso que usa la 006 para guardar notas y coordinar la lectura del padrón con las altas y los traslados de la 004.
- [x] Validar que la evaluación esté configurada y que todos los estudiantes del padrón tengan calificados todos sus criterios. Si hay pendientes, identificar al estudiante y al criterio, y bloquear el cierre.
- [x] Obtener los resultados con `CalcularCalificacionesService`. Guardar las notas finales, los créditos usados y la marca de cierre en una sola transacción. Actualizar esos datos al volver a cerrar el curso.
- [x] Implementar `ReaperturaCursoService`. Comprobar que el curso esté cerrado y que su periodo esté activo al solicitar. Reutilizar la solicitud si ya existe una pendiente para ese curso.
- [x] Al aprobar, bloquear el curso y verificar que siga cerrado, que la solicitud siga pendiente y que el periodo siga activo. Registrar la aprobación y reabrir el curso en la misma transacción.

## Resumen y pantallas

- [x] Implementar `CalcularResumenSemestralService` a partir de los resultados y créditos guardados al cierre. Mostrar «Pendiente» si algún curso de la sección está abierto o falta un resultado necesario.
- [x] Calcular el puntaje por curso, el puntaje semestral, los créditos totales y el promedio a tres decimales. Determinar la condición con el porcentaje de créditos aprobados antes de redondear.
- [x] Crear en Filament la revisión por periodo y sección. Mostrar el estado de cada curso, los estudiantes y criterios pendientes, los resultados de los cursos cerrados y el resumen semestral por estudiante.
- [x] Agregar las acciones de cierre y solicitud para Secretaría, y la vista de aprobación para el Administrador.

## Validación y cierre de la feature

- [x] Probar que Secretaría puede cerrar un curso con calificaciones completas y que el sistema identifica los pendientes cuando corresponde. Verificar que el docente pueda consultar las notas cerradas en modo de solo lectura.
- [x] Probar los permisos de solicitud y aprobación, la reutilización de solicitudes pendientes y el rechazo de una aprobación cuando el periodo deje de estar activo.
- [x] Probar que la aprobación reabre el curso de inmediato, que el resumen vuelve a «Pendiente» y que el nuevo cierre incorpora las notas corregidas.
- [x] Probar el cálculo del promedio y las condiciones en los límites de `75 %` y `100 %`. Verificar que el ejemplo de `spec.md` produzca un puntaje de `54`, un promedio de `13.500` y la condición «Repitencia».
- [x] Probar con dos conexiones a PostgreSQL ambos órdenes entre el guardado de notas y el cierre. Verificar que el cierre incluya las notas guardadas primero y que el servidor rechace un guardado posterior al cierre.
- [x] Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.
- [x] Validar los criterios de aceptación de `spec.md` y marcar los cumplidos.
- [x] Al completar las validaciones, cambiar el estado de `spec.md` a `implementado ✅` y mover la feature a «Hecho» en `../../constitution/roadmap.md`.