# 006 · Registro y cálculo de calificaciones — Tareas

## Modelo y cálculo

- [x] Crear `CalificacionCriterio` y la migración de `calificaciones_criterio`. Vincular cada registro a una fila del padrón y un criterio. Exigir que esa combinación sea única y usar una clave foránea restrictiva hacia el criterio.
- [x] Guardar el nivel `PI`, `I`, `P`, `L`, `D` o `null` para «Pendiente», junto con el usuario, la fecha y la hora del último cambio.
- [x] Implementar `CalcularCalificacionesService` en `app/Services/Academico/`. Devolver los resultados como «Pendiente» cuando falte algún criterio configurado del estudiante.
- [x] Calcular el promedio de cada competencia a un decimal y obtener su nivel. Promediar los valores enteros de esos niveles para obtener `Val`, redondeado a un decimal.
- [x] Aplicar la tabla de `spec.md` con comparaciones en décimas enteras. Obtener el nivel final, la nota vigesimal y la condición del curso.

## Permisos y guardado

- [x] Agregar a `CursoProgramadoPolicy` los permisos de consulta y registro para el docente responsable vigente. Aplicarlos también al ejecutar las acciones de Livewire.
- [x] Implementar `RegistrarCalificacionesService` para recibir al docente autenticado y las celdas modificadas. En una transacción, bloquear el curso programado, consultar el periodo con un bloqueo compartido y bloquear las filas afectadas del padrón.
- [x] Verificar dentro de la transacción que el periodo esté activo, que el curso siga abierto y configurado, y que el docente siga asignado. Validar que cada estudiante pertenezca al padrón de la sección y cada criterio a la configuración vigente del curso.
- [x] Guardar los cambios del lote y actualizar el usuario, la fecha y la hora en cada celda modificada, incluido el retorno a «Pendiente». Registrar en el padrón la primera calificación efectiva de cada estudiante para aplicar la regla de traslado de la 004.

## Matriz y reconfiguración

- [x] Agregar «Registrar calificaciones» en «Mis cursos». Mostrar el padrón en el orden de la 004 y los selectores de criterios agrupados por competencia según la 005.
- [x] Agregar «Guardar avances» para guardar las celdas editadas juntas. Después de confirmar el guardado, actualizar las columnas «Nivel final», «Nota vigesimal» y «Condición» de los estudiantes afectados.
- [x] Mostrar la matriz en modo de solo lectura cuando el curso esté cerrado o el periodo haya terminado.
- [x] Actualizar la acción de la 005 y `ConfigurarEvaluacionService` para habilitar la edición cuando queden cero calificaciones vigentes en todo el curso programado. Verificar esa condición bajo el mismo bloqueo que usa el guardado de notas.
- [x] Al retirar un criterio de la configuración, eliminar sus registros pendientes dentro de la misma transacción.

## Validación y cierre

- [x] Probar en `tests/Unit/` los límites de la tabla vigesimal, el caso de promedios `4.7` y `5.0` que devuelve `Val = 4.5` y nota `16`, y el resultado `D` con nota `20` para una, dos y tres competencias.
- [x] Probar en `tests/Feature/` el guardado parcial, el cálculo al completar la evaluación, la corrección de un nivel y el retorno a «Pendiente». Verificar quién hizo el último cambio y cuándo.
- [x] Probar los permisos de registro, el rechazo al guardar fuera del periodo activo o con el curso cerrado, y la consulta histórica del docente responsable.
- [x] Verificar que una sola calificación vigente mantenga la configuración en modo de consulta y que retirar la última habilite «Configurar evaluación» para ese curso.
- [x] Probar con dos conexiones a PostgreSQL el guardado simultáneo con una reasignación, un traslado o una reconfiguración. Forzar un fallo en un lote y verificar la reversión de las notas, la trazabilidad y las marcas del padrón.
- [x] Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.
- [x] Validar cada criterio de aceptación en `spec.md` y marcar los cumplidos.
- [x] Al completar las validaciones, cambiar el estado de `spec.md` a `implementado ✅` y mover la feature a «Hecho» en `../../constitution/roadmap.md`.