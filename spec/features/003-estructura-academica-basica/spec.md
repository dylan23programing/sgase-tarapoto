# 003 · Estructura académica básica

**Estado:** implementado ✅

## Qué hace

El Secretario Académico registra y edita los programas de estudio, sus planes curriculares y los cursos de cada plan. Cada curso se registra con el ciclo y los créditos que le corresponden dentro de ese plan; el ciclo se selecciona en números romanos del I al X y los créditos son enteros.

El Secretario Académico también registra los periodos académicos, prepara los próximos y activa el que corresponde. La institución puede tener un solo periodo activo a la vez.

## Por qué

La programación de cursos y la generación de reportes requieren identificar a qué programa y plan pertenece cada curso, cuántos créditos tiene y en qué periodo se dicta. Conservar los planes anteriores permite mantener la referencia curricular de los estudiantes que ingresaron con ellos.

## Reglas de negocio

1. **Acceso reservado a Secretaría Académica** — Solo el Secretario Académico puede consultar, crear y editar programas, planes, cursos y periodos, así como marcar un plan como vigente o activar un periodo. El Administrador del Sistema y el Docente reciben una denegación, incluso al abrir una URL directa o ejecutar una acción de Livewire.

2. **Programas y planes** — El nombre del programa es obligatorio, tiene como máximo 150 caracteres y es único sin distinguir mayúsculas de minúsculas. Cada plan pertenece a un programa. El nombre del plan es obligatorio, tiene como máximo 150 caracteres y es único dentro de su programa sin distinguir mayúsculas de minúsculas. Los planes nuevos se crean sin vigencia. El Secretario Académico puede cambiar el programa de estudio de un plan curricular únicamente mientras ese plan no tenga cursos ni secciones asociadas; en caso contrario el sistema rechaza el cambio, conserva la asociación original e indica el motivo.

3. **Vigencia de planes** — Cada programa puede tener como máximo un plan vigente a la vez. El plan vigente es el aplicable a los nuevos ingresos. Al marcar otro plan como vigente, el anterior deja de estarlo, pero permanece disponible para consulta con todos sus cursos, ciclos y créditos. Los demás programas no se ven afectados. Volver a marcar el mismo plan no produce cambios.

4. **Cursos** — Cada curso pertenece a un plan curricular. Su nombre es obligatorio, tiene como máximo 150 caracteres y es único dentro del plan sin distinguir mayúsculas de minúsculas. El ciclo es obligatorio y se selecciona entre los números romanos I y X; se guarda como un ordinal entero de 1 a 10 para ordenar y filtrar, y se muestra en romano. Los créditos son obligatorios, enteros y deben estar entre 1 y 30. El alta y la edición de cursos se realizan desde la ficha del plan; el plan no se puede cambiar desde el formulario del curso.

5. **Periodos académicos** — El identificador es obligatorio, tiene el formato `YYYY-I` o `YYYY-II`, se guarda en mayúsculas, tiene como máximo 7 caracteres y es único. Las fechas de inicio y fin son obligatorias. El sistema rechaza una fecha de fin anterior a la de inicio; se admite que ambas fechas sean iguales. Los periodos nuevos se crean inactivos.

6. **Activación de periodos** — La institución puede tener como máximo un periodo activo a la vez. Se puede registrar un periodo futuro mientras el actual sigue activo. Al activar otro periodo, el anterior deja de estar activo pero permanece disponible para consulta. Volver a activar el mismo periodo no produce cambios.

7. **Conservación del historial** — Los programas, planes, cursos y periodos no se eliminan desde el panel. Las políticas deniegan el borrado y las claves foráneas impiden eliminar registros con dependencias. Los registros anteriores se conservan para consulta.

8. **Concurrencia e idempotencia** — Los cambios de vigencia y activación se ejecutan en una transacción. Si dos solicitudes intentan dejar dos planes vigentes en el mismo programa o dos periodos activos al mismo tiempo, PostgreSQL rechaza una de ellas y el sistema informa al Secretario Académico para que actualice el listado antes de reintentar. La operación conserva la marca anterior si falla.

## Criterios de aceptación

- [x] Solo el Secretario Académico puede consultar el módulo de estructura académica. El Administrador del Sistema y el Docente reciben una denegación al abrir una URL directa.
- [x] Solo el Secretario Académico puede crear y editar programas, planes, cursos y periodos. Las solicitudes de otros roles se rechazan, incluidas las acciones de Livewire.
- [x] Solo el Secretario Académico puede marcar un plan como vigente o activar un periodo. Las solicitudes de otros roles se rechazan, incluidas las acciones de Livewire.
- [x] El sistema valida que el nombre del programa sea obligatorio y único sin distinguir mayúsculas de minúsculas.
- [x] Cada plan curricular pertenece a un programa. El nombre del plan es obligatorio y único dentro de su programa sin distinguir mayúsculas de minúsculas.
- [x] El programa de un plan curricular solo se puede cambiar mientras el plan no tenga cursos ni secciones. Si los tiene, el sistema rechaza el cambio, conserva la asociación original e indica el motivo.
- [x] Desde un programa se pueden consultar todos sus planes y se identifica el plan vigente aplicable a los nuevos ingresos.
- [x] Al registrar un curso en un plan curricular, el sistema exige nombre, ciclo y créditos. El ciclo debe estar entre I y X y los créditos deben ser un entero entre 1 y 30. Ambos datos se muestran al consultar los cursos del plan.
- [x] El curso creado desde la ficha de un plan queda vinculado a ese plan y no se puede mover a otro plan desde la edición.
- [x] Cada programa puede tener como máximo un plan curricular vigente a la vez.
- [x] Al cambiar el plan vigente, el plan anterior sigue disponible para consulta con sus cursos, ciclos y créditos, y los demás programas conservan su propia vigencia.
- [x] Volver a marcar el mismo plan como vigente conserva el resultado sin cambios.
- [x] Cada periodo académico se registra con un identificador con formato `YYYY-I` o `YYYY-II`, en mayúsculas y único, y con fechas de inicio y fin. El sistema rechaza una fecha de fin anterior a la de inicio.
- [x] Se puede registrar un periodo futuro mientras el actual sigue activo. El sistema impide que dos periodos queden activos al mismo tiempo y permite consultar los periodos anteriores.
- [x] Al activar un periodo, el periodo anterior sigue disponible para consulta. Volver a activar el mismo periodo conserva el resultado sin cambios.
- [x] Si dos solicitudes intentan establecer dos planes vigentes en el mismo programa o dos periodos activos al mismo tiempo, una es rechazada, se conserva la marca anterior y se muestra un mensaje para actualizar el listado y reintentar.
- [x] Los programas, planes, cursos y periodos no se pueden eliminar desde el panel y permanecen disponibles para consulta.
- [x] Las pantallas se pueden usar en escritorio y móvil, presentan mensajes en español y mantienen disponibles los registros anteriores.
- [x] La suite de pruebas pasa contra PostgreSQL de pruebas, `vendor/bin/pint --format agent` no reporta cambios pendientes y `npm run build` compila los recursos frontend.

## Fuera de alcance

- Programación de cursos por sección y periodo, incluida la asignación del docente a cada curso programado.
- Vinculación de estudiantes a planes curriculares y gestión de matrículas.
- Registro de calificaciones y exportación de reportes académicos.
- Eliminación física o lógica de programas, planes, cursos y periodos.
- Auditoría de cambios de los registros académicos.
