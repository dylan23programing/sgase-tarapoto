# 004 · Docentes, estudiantes y secciones — Plan

## Enfoque

Implementar en Filament la gestión de docentes, estudiantes y secciones para Secretaría Académica. Reutilizar las cuentas y los roles de la 002, y los periodos, programas, planes y cursos de la 003. Aplicar las restricciones de unicidad y las operaciones que modifican varias filas en PostgreSQL.

La implementación sigue [spec.md](spec.md) y [tech-stack.md](../../constitution/tech-stack.md).

## Implementación

1. **Modelos y migraciones** — Crear los modelos en `app/Models/` y las migraciones en `database/migrations/`.

   | Tabla | Datos y restricciones |
   |---|---|
   | `docentes` | Cuenta institucional vinculada mediante `user_id` obligatorio y único. El DNI, los apellidos y los nombres se consultan desde la cuenta. |
   | `estudiantes` | DNI único como texto de ocho dígitos, apellido paterno, apellido materno y nombres. El DNI se usa como N.° de matrícula. |
   | `secciones` | Periodo académico, plan curricular, ciclo y denominación. La combinación de estos cuatro campos es única. |
   | `padron_seccion` | Estudiante, sección, periodo y fecha de primera calificación, inicialmente vacía. La combinación de estudiante y periodo es única. Una clave foránea compuesta garantiza que el periodo coincida con el de la sección. |
   | `cursos_programados` | Sección, curso del plan, docente responsable opcional y fecha de cierre, inicialmente vacía. La combinación de sección y curso es única. |

2. **Permisos y fichas** — Crear los recursos de docentes y estudiantes en `app/Filament/Resources/`. Al crear un perfil docente, ofrecer las cuentas existentes con rol `Docente` que aún estén disponibles para vincular. En `app/Policies/`, reservar al Secretario Académico las operaciones de gestión de fichas, secciones, padrones y asignaciones. Verificar el permiso también al ejecutar cada acción personalizada.

3. **Formulario de secciones** — Solicitar periodo académico, programa de estudio, plan curricular y ciclo, en ese orden. Filtrar los planes por programa y los ciclos por plan. Limpiar las selecciones dependientes al cambiar de programa o plan y validar esas relaciones en el servidor. Mostrar el programa y el nombre del plan juntos en el listado y en la ficha. Permitir preparar la sección, el padrón y las asignaciones en un periodo futuro ya registrado.

4. **Denominación y programación de cursos** — Implementar el alta en `app/Services/Secciones/`. Para el primer grupo del mismo periodo, plan y ciclo, ofrecer `Única`. Para el segundo, permitir elegir `A` o `B` y asignar al grupo existente la letra restante. Bloquear la fila del plan curricular antes de consultar los grupos, para que dos altas simultáneas respeten el límite de dos. Guardar en una sola transacción la sección, el cambio de denominación cuando corresponda y todos los cursos del ciclo.

5. **Padrón y traslados** — Agregar a la ficha de la sección un buscador de estudiantes por DNI, apellidos o nombres. Consultar el mismo padrón desde todos los cursos y ordenarlo alfabéticamente por apellido paterno, apellido materno y nombres, con el DNI como desempate. Para trasladar al estudiante, bloquear su fila del padrón, verificar que el destino pertenezca al mismo periodo y que la fecha de primera calificación esté vacía, y actualizar la sección en una transacción.

6. **Asignación docente** — Agregar la acción de asignar o cambiar al responsable desde el listado de cursos programados. Mostrar «Docente por asignar» cuando el campo esté vacío. Al guardar una asignación, verificar en una transacción que el curso siga abierto. La feature 006 comprobará el responsable actual al autorizar el registro y la edición de notas. La reasignación conserva el identificador del curso programado al que pertenecen las calificaciones.

7. **Validación** — Cubrir en `tests/Feature/` los permisos, la selección de programa y plan, la preparación de un periodo futuro, la generación de cursos y la transición de `Única` a `A` y `B`. Probar el orden del padrón, los duplicados, los traslados antes y después de la primera calificación y la reasignación de cursos abiertos y cerrados. Verificar con dos conexiones a PostgreSQL el alta simultánea de grupos y la incorporación del mismo estudiante a dos secciones. Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` y `npm run build`.

## Decisiones

- **Programa derivado del plan** — El programa se usa para filtrar el formulario. La sección guarda el plan curricular como referencia para obtener su programa.
- **Padrón compartido** — Cada curso consulta la lista de su sección. Las incorporaciones y los traslados se reflejan en todos sus cursos.
- **Denominación editable al agregar el segundo grupo** — Cambiar de `Única` a una letra conserva el identificador de la sección y sus vínculos con el padrón, los cursos y los docentes.

## Riesgos

- **Altas simultáneas** — Verificar el número de grupos bajo el bloqueo del plan y usar la restricción única del padrón para impedir dos asignaciones del mismo estudiante en un periodo.
- **Traslado mientras se guarda una nota** — La 006 actualizará la fecha de primera calificación en la misma transacción que guarda la nota, bloqueando la fila del padrón y comprobando que el estudiante siga en la sección.
- **Reasignación durante el cierre** — La 007 actualizará la fecha de cierre bajo el mismo bloqueo del curso programado que usa la reasignación. Las pruebas de la 004 prepararán cursos abiertos y cerrados para verificar ambos casos.