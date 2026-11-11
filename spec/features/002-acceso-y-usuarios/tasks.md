# 002 · Acceso y usuarios — Tareas

## Datos y permisos

- [ ] Eliminar `name`, `email` y `email_verified_at` de `users`, y la tabla `password_reset_tokens`; actualizar `UserFactory` y `DatabaseSeeder` para no depender del correo electrónico.
- [ ] Instalar y configurar Spatie Laravel Permission 8 con el guard `web`, publicar y ejecutar su migración y añadir el trait `HasRoles` al modelo `User`.
- [ ] Adaptar `app/Models/User.php` y las migraciones para almacenar DNI, apellidos, nombres, `username`, estado, indicador de cambio obligatorio y versión de sesión.
- [ ] Validar el DNI como texto de ocho dígitos para conservar los ceros iniciales. Normalizar el `username` a minúsculas y validar que tenga de 4 a 30 caracteres entre `a-z`, `0-9`, punto y guion bajo. Crear índices únicos para ambos campos.
- [ ] Crear los roles fijos `Administrador del Sistema`, `Secretario Académico` y `Docente` en `database/seeders/` con el guard `web`. Asignar exactamente un rol por cuenta.
- [ ] Implementar `UserPolicy` para autorizar en el servidor las acciones reservadas al Administrador del Sistema.

## Ingreso y sesiones

- [ ] Configurar en Filament el ingreso con `username` y contraseña para cuentas activas. Usar un mensaje genérico al rechazar las credenciales.
- [ ] Implementar un contador atómico por `username` normalizado, sin distinguir mayúsculas de minúsculas ni considerar la IP de origen. Bloquear el ingreso durante 60 segundos desde el quinto fallo consecutivo y reiniciar el contador tras un ingreso correcto o al vencer el bloqueo.
- [ ] Configurar las sesiones en PostgreSQL con 60 minutos de inactividad: fijar `SESSION_LIFETIME=60` en `.env`, `.env.example` y `config/session.php`. Regenerar el identificador al ingresar e invalidar la sesión actual al salir.
- [ ] Registrar middleware persistente en Filament para verificar el estado de la cuenta y la versión de sesión en cada solicitud protegida, incluidas las de Livewire.
- [ ] Permitir únicamente el cambio de contraseña y el cierre de sesión mientras esté pendiente el cambio obligatorio.

## Gestión de cuentas y contraseñas

- [ ] Crear el recurso de usuarios en Filament con listado paginado, búsqueda por DNI, nombres, apellidos y `username`, y filtros por rol y estado.
- [ ] Implementar los servicios de alta, edición, activación, desactivación y restablecimiento. Crear las cuentas activas por defecto y registrar quién y cuándo realizó el alta y la última modificación.
- [ ] Restringir la desactivación y el cambio de rol de un administrador a otro administrador. Proteger al último administrador activo con una transacción y un bloqueo de la fila del rol antes de comprobar cuántos quedan.
- [ ] Generar una contraseña temporal de al menos 12 caracteres en el alta y el restablecimiento. Guardar su hash, activar el cambio obligatorio y mostrar el valor una sola vez para su entrega privada.
- [ ] Revocar todas las sesiones anteriores al desactivar una cuenta o restablecer su contraseña. Conservar la cuenta y su historial al desactivarla.
- [ ] Crear la página de perfil para consultar los datos propios y cambiar la contraseña. Verificar la contraseña actual en el cambio voluntario y admitir frases de al menos 12 caracteres.
- [ ] Actualizar en una transacción el hash, el indicador de cambio obligatorio y la versión de sesión al completar el cambio de contraseña. Renovar únicamente la sesión actual.

## Comandos Artisan

- [ ] Crear un comando interactivo para dar de alta al primer administrador y otro para restablecer el acceso de un administrador en caso de emergencia.
- [ ] Reutilizar los servicios de cuentas en ambos comandos, registrar el usuario del sistema operativo en el log de auditoría, dejar `created_by_id` y `updated_by_id` nulos y mostrar la contraseña temporal una sola vez en la terminal.

## Validación y cierre

- [ ] Probar que el alta, el ingreso y la recuperación no solicitan ni usan correo electrónico.
- [ ] Probar que las variantes de mayúsculas/minúsculas comparten el contador de intentos y que el bloqueo expira a los 60 segundos.
- [ ] Probar que las operaciones de terminal registran el usuario del SO y dejan los campos de autor nulos.
- [ ] Verificar que no queden referencias a `name`, `email` o `password_reset_tokens` en el modelo, las migraciones, los factories, los seeders y las pruebas.
- [ ] Verificar que el enlace del roadmap a la feature 002 resuelva a la carpeta correcta.
- [ ] Probar con Pest el ingreso y cierre de sesión, el bloqueo al quinto fallo, el desbloqueo a los 60 segundos y la expiración tras 60 minutos de inactividad.
- [ ] Verificar la unicidad de DNI y `username`, la asignación de un único rol y las restricciones de acceso mediante URL directa y acciones de Livewire.
- [ ] Probar el cambio obligatorio y la revocación desde dos sesiones simultáneas. Verificar qué sesión conserva el acceso después de un cambio voluntario, un restablecimiento o una desactivación seguida de reactivación.
- [ ] Probar con dos conexiones a PostgreSQL que las operaciones simultáneas conservan al menos un administrador activo.
- [ ] Verificar que el valor de la contraseña temporal se muestre una sola vez y quede fuera de los logs, la caché y el estado de Livewire.
- [ ] Revisar los formularios y el listado en escritorio y móvil. Ejecutar `php artisan test --compact` contra PostgreSQL de pruebas, `vendor/bin/pint --test` y `npm run build`.
- [ ] Validar cada criterio de aceptación en `spec.md` y marcar los cumplidos.
- [ ] Cuando se cumplan todos los criterios, cambiar el estado de `spec.md` a `implementado ✅` y mover la feature a «Hecho» en `../../constitution/roadmap.md`.