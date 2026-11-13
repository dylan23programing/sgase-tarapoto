# 003 · Estructura académica básica — Tareas

## Modelos y base de datos

- [x] Crear las migraciones y los modelos de programas de estudio y planes curriculares. Guardar el nombre de cada registro, vincular cada plan a un programa y crear los planes con `vigente` en `false`.
- [x] Agregar la restricción de nombre único del programa sin distinguir mayúsculas y la de nombre único del plan dentro de su programa.
- [x] Crear la migración y el modelo de cursos con nombre, plan curricular, ciclo entero de 1 a 10 y créditos enteros de 1 a 30. Agregar la restricción de nombre único dentro del plan.
- [x] Crear la migración y el modelo de periodos académicos con identificador único con formato `YYYY-I` o `YYYY-II`, fecha de inicio, fecha de fin y `activo` en `false` por defecto.
- [x] Definir las relaciones de programa a planes y de plan a cursos, con claves foráneas `restrictOnDelete()` e índices.
- [x] Crear un enum `App\Enums\Ciclo` con los valores 1 a 10 y sus etiquetas romanas I a X.
- [x] Crear con `DB::statement` el índice único parcial sobre `programa_estudio_id` para los planes con `vigente = true`.
- [x] Crear con `DB::statement` el índice único parcial sobre `activo` para los periodos con `activo = true`.
- [x] Crear los índices funcionales de unicidad de nombres sin distinguir mayúsculas y eliminarlos correctamente en `down()`.
- [x] Validar los campos obligatorios, las longitudes máximas, el ciclo, los créditos, el formato del identificador y el orden de las fechas. Rechazar una fecha de fin anterior a la fecha de inicio y admitir fechas iguales.

## Permisos y cambios de estado

- [x] Agregar `esSecretarioAcademico()` al modelo `User`, junto a `esAdministrador()`.
- [x] Crear las políticas de programas, planes, cursos y periodos que reservan consulta, altas, ediciones, vigencia y activación al `Secretario Académico`.
- [x] Denegar en las políticas las acciones de borrado, restauración y borrado forzado.
- [x] Comprobar los permisos en el servidor al ejecutar las acciones de Filament, además de controlar su visibilidad, para rechazar acciones de Livewire de otros roles.
- [x] Implementar el cambio de plan vigente en una transacción que bloquee el programa, retire la marca anterior del mismo programa y la aplique al plan elegido.
- [x] Implementar la activación de un periodo en una transacción que serialice la operación, retire la marca anterior y la aplique al periodo elegido.
- [x] Mantener el mismo resultado cuando se vuelve a seleccionar el plan vigente o el periodo activo.
- [x] Mostrar un mensaje para actualizar el listado y reintentar si un cambio simultáneo genera un conflicto de unicidad, conservando la marca anterior.

## Factories y seeders

- [x] Crear las factories de programas, planes, cursos y periodos con estados `vigente()`, `activo()` y cursos asociados.
- [x] Crear un seeder de estructura académica con datos de ejemplo para desarrollo local, sin incluirlo en `DatabaseSeeder` de producción.

## Panel de Secretaría Académica

- [x] Crear los recursos de programas, planes y periodos en Filament. Mostrar desde cada programa todos sus planes e identificar el vigente para nuevos ingresos.
- [x] Gestionar los cursos desde la ficha del plan. Vincular cada alta al plan de esa ficha, no exponer el plan en el formulario, limitar las ediciones a sus cursos y mostrar el ciclo en romano y los créditos en el listado.
- [x] Agregar las acciones «Marcar como vigente» y «Activar periodo», con confirmación y autorización.
- [x] Mantener disponibles para consulta los planes y periodos anteriores.
- [x] Ocultar el módulo a los roles distintos de Secretaría Académica y denegar el acceso directo a las URLs.
- [x] Usar el grupo de navegación «Estructura académica», etiquetas y mensajes en español, y verificar la visualización en escritorio y móvil.
- [x] No incluir acciones de borrado ni de borrado masivo en ninguno de los recursos.

## Validación y cierre

- [x] Probar que el Secretario Académico puede consultar, crear y editar los registros y que las solicitudes de otros roles se rechazan, incluidas las URL directas y las acciones de Livewire.
- [x] Probar que solo el Secretario Académico puede marcar un plan como vigente y activar un periodo.
- [x] Probar la asociación de cursos al plan correcto, el registro de ciclos y créditos, la unicidad de nombres, la unicidad del identificador del periodo y la validación de fechas.
- [x] Verificar que el cambio de vigencia conserva los cursos, ciclos y créditos del plan anterior y respeta la vigencia de los demás programas.
- [x] Verificar que se puede preparar un periodo futuro mientras el actual sigue activo y consultar el anterior después de activar el siguiente.
- [x] Verificar que volver a marcar el mismo plan o activar el mismo periodo no altera el resultado.
- [x] Probar las restricciones de PostgreSQL: dos planes vigentes en el mismo programa y dos periodos activos son rechazados; dos planes vigentes en programas distintos son admitidos.
- [x] Forzar un fallo durante un cambio de estado y comprobar que la transacción conserva la marca anterior.
- [x] Si la prueba de concurrencia con dos conexiones es estable, incluirla; de lo contrario, documentar la verificación de las restricciones y del rollback.
- [x] Ejecutar `php artisan test --compact` contra PostgreSQL de pruebas, `vendor/bin/pint --format agent` y `npm run build`.
- [x] Validar cada criterio de aceptación en `spec.md` y marcar los cumplidos.
- [x] Cuando se cumplan todos los criterios, cambiar el estado de `spec.md` a `implementado ✅` y mover la feature a «Hecho» en `../../constitution/roadmap.md`.
