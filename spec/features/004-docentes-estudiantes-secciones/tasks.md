# 004 · Docentes, estudiantes y secciones — Tareas

## Modelos y base de datos

- [x] Crear el modelo y la migración de `docentes` con `user_id` obligatorio y único. Consultar el DNI, los apellidos y los nombres desde la cuenta vinculada.
- [x] Crear el modelo y la migración de `estudiantes` con DNI único de ocho dígitos guardado como texto, apellido paterno, apellido materno y nombres. Usar el DNI como N.° de matrícula.
- [x] Crear el modelo y la migración de `secciones` con una restricción única para la combinación de periodo académico, plan curricular, ciclo y denominación.
- [x] Crear el modelo y la migración de `padron_seccion`. Impedir que un estudiante figure en dos secciones del mismo periodo, garantizar que el periodo del padrón coincida con el de la sección y dejar vacía la fecha de primera calificación al agregarlo.
- [x] Crear el modelo y la migración de `cursos_programados`. Exigir una combinación única de sección y curso, y permitir que el docente responsable y la fecha de cierre queden inicialmente vacíos.

## Panel de Secretaría Académica

- [x] Crear las políticas que reservan la gestión de perfiles docentes, estudiantes, secciones, padrones y asignaciones al Secretario Académico. Aplicarlas también en las acciones personalizadas de Filament.
- [x] Crear los recursos de docentes y estudiantes. Al registrar un docente, mostrar las cuentas existentes con rol `Docente` que estén disponibles para vincular.
- [x] Crear el formulario de sección con selectores de periodo, programa, plan curricular y ciclo. Filtrar los planes por programa y los ciclos por plan. Limpiar las selecciones dependientes al cambiar de programa o plan y validar la combinación en el servidor.
- [x] Mostrar juntos el programa de estudio y el plan curricular en el listado y en la ficha de la sección. Obtener el programa desde el plan guardado.
- [x] Permitir que Secretaría prepare secciones, padrones y asignaciones docentes en un periodo futuro registrado, antes de activarlo.

## Creación de secciones y cursos

- [x] Implementar el alta en `app/Services/Secciones/`. Bloquear la fila del plan antes de consultar cuántos grupos existen para el mismo periodo, plan y ciclo.
- [x] Denominar `Única` al primer grupo. Al crear el segundo, asignarle la letra elegida (`A` o `B`) y aplicar la otra al primer grupo, conservando su identificador, padrón y cursos. Rechazar un tercer grupo.
- [x] Agregar automáticamente todos los cursos del ciclo seleccionado en el plan. Guardar la sección, el cambio de denominación y los cursos programados en una sola transacción.

## Padrón y asignación docente

- [x] Incorporar un buscador por DNI, apellidos o nombres para agregar estudiantes registrados al padrón de la sección.
- [x] Mostrar el padrón común en todos los cursos, ordenado por apellido paterno, apellido materno y nombres, con el DNI como desempate.
- [x] Implementar el traslado en una transacción. Bloquear la fila del padrón, verificar que el destino esté en el mismo periodo y que el estudiante aún no tenga su primera calificación en la sección de origen, y actualizar su sección.
- [x] Agregar la acción para asignar un docente responsable a cada curso programado. Mostrar «Docente por asignar» en los cursos que estén pendientes.
- [x] Permitir el cambio de responsable mientras el curso esté abierto. Bloquear la fila del curso programado antes de comprobar el cierre y actualizar al docente, conservando el identificador del curso.
- [x] Verificar que `plan.md` documente cómo la 006 comprobará al responsable actual y registrará la primera calificación bajo el bloqueo del padrón, y cómo la 007 usará el mismo bloqueo que la reasignación al cerrar un curso.

## Validación y cierre

- [x] Probar que Secretaría puede gestionar los registros y que las operaciones de otros roles se rechazan, incluidas las acciones de Livewire.
- [x] Probar los filtros de programa, plan y ciclo, el rechazo de combinaciones inválidas y la preparación de una sección en un periodo futuro.
- [x] Verificar la creación automática de cursos, la transición de `Única` a `A` y `B`, y la conservación del padrón y los cursos del primer grupo.
- [x] Probar el orden alfabético del padrón, el rechazo de duplicados y el traslado antes y después de la primera calificación.
- [x] Probar la asignación por curso y sección, el estado «Docente por asignar» y la reasignación con cursos abiertos y cerrados.
- [x] Probar con dos conexiones a PostgreSQL las altas simultáneas de grupos y los intentos de agregar al mismo estudiante a dos secciones del mismo periodo.
- [x] Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.
- [x] Validar cada criterio de aceptación en `spec.md` y marcar los cumplidos.
- [x] Cuando se cumplan todos los criterios, cambiar el estado de `spec.md` a `implementado ✅` y mover la feature a «Hecho» en `../../constitution/roadmap.md`.