# 005 · Competencias y criterios de evaluación — Tareas

## Modelos y base de datos

- [x] Crear el modelo y la migración de `competencias`. Vincular cada competencia a un curso programado y exigir una posición del 1 al 3, única dentro del curso, con `CHECK (posicion BETWEEN 1 AND 3)`.
- [x] Crear el modelo y la migración de `criterios_evaluacion`. Vincular cada criterio a una competencia y exigir una posición del 1 al 3, única dentro de la competencia, con `CHECK (posicion BETWEEN 1 AND 3)`.
- [x] Agregar `primera_calificacion_at` a `cursos_programados` con valor inicial nulo.

## Permisos y formulario

- [x] Agregar en `CursoProgramadoPolicy` el método `configurarEvaluacion(User, CursoProgramado)` para el docente responsable vigente. Aplicarlo al abrir la página y al guardar, incluidas las acciones de Livewire.
- [x] Crear `app/Filament/Pages/MisCursos.php` como un listado simple con acciones de Filament. Identificar cada asignación por curso, sección y periodo, e incluir los periodos futuros.
- [x] Ofrecer la acción «Configurar evaluación» mientras el curso no tenga registrada su primera calificación y permitir consultar la configuración guardada después.
- [x] Mostrar un selector de una a tres competencias y un selector de uno a tres criterios para cada competencia. Generar las etiquetas a partir de sus posiciones.
- [x] Cargar las cantidades guardadas al abrir el formulario. Mostrar la configuración en modo de consulta cuando el curso tenga registrada su primera calificación.

## Guardado e integración

- [x] Implementar `ConfigurarEvaluacionService::configurar(CursoProgramado $curso, array $datos, User $usuario)` en `app/Services/Academico/`. La página obtiene al usuario autenticado y lo pasa como argumento obligatorio.
- [x] Usar una sola estructura de entrada para las cantidades: número de competencias y arreglo de cantidades de criterios por competencia. Validar en el servidor la cantidad de competencias y exigir exactamente una cantidad válida de criterios por cada competencia seleccionada.
- [x] Dentro de la transacción, bloquear la fila del curso programado, aplicar la política al responsable vigente y comprobar que `primera_calificacion_at` esté vacío antes de guardar.
- [x] Actualizar las competencias y los criterios por posición. Al reducir las cantidades, retirar las posiciones sobrantes y los criterios de las competencias retiradas dentro de la misma transacción.
- [x] Generar posiciones consecutivas desde 1 para competencias y criterios, validando que la configuración esté completa.
- [x] Mostrar un mensaje si el curso fue reasignado mientras el formulario estaba abierto y devolver al docente a «Mis cursos».
- [x] Verificar que `plan.md` documente para la 006 el uso del mismo bloqueo, la comprobación de la configuración completa y de la pertenencia del criterio al curso, y el registro de `primera_calificacion_at` en la transacción de la primera nota. Dejar prevista la prueba de guardados simultáneos para la 006.

## Validación y cierre

- [x] Probar que solo el docente responsable puede guardar la configuración. Verificar el rechazo a Secretaría Académica, al Administrador del Sistema y a otros docentes.
- [x] Probar que el docente puede configurar un curso de un periodo futuro y que las secciones `A` y `B` pueden guardar cantidades distintas para el mismo curso.
- [x] Probar los límites de una a tres competencias y de uno a tres criterios, incluidas cantidades distintas por competencia. Verificar el rechazo de cantidades faltantes o fuera de rango.
- [x] Probar que al reducir las cantidades se muestran las posiciones correctas. Forzar un fallo durante el guardado y comprobar que la transacción revierte el cambio completo.
- [x] Probar que el docente entrante puede consultar la configuración guardada tras una reasignación y que el docente anterior pierde el permiso de editarla.
- [x] Probar la edición antes de la primera nota. Preparar un curso con `primera_calificacion_at` registrado y comprobar que se puede consultar la configuración y que el servidor rechaza los cambios.
- [x] Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.
- [x] Validar los criterios de aceptación de la 005 en `spec.md` y marcar los cumplidos. Verificar el uso de la configuración en el registro efectivo de notas como parte de la 006.
- [x] Al completar las validaciones de la 005, cambiar el estado de `spec.md` a `implementado ✅` y mover la feature a «Hecho» en `../../constitution/roadmap.md`.