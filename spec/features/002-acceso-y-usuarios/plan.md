# 002 · Acceso y usuarios — Plan

## Enfoque

Implementar el acceso institucional en el panel Filament 5 con la autenticación de Laravel 13, los roles fijos de Spatie Laravel Permission y PostgreSQL. Centralizar las operaciones de cuentas y contraseñas en `app/Services/Usuarios/` para aplicar las mismas reglas desde el panel y los comandos Artisan.

El plan sigue los criterios de [spec.md](spec.md) y el stack definido en [tech-stack.md](../../constitution/tech-stack.md).

## Implementación

1. **Modelo de usuario** — Adaptar `app/Models/User.php` y las migraciones en `database/migrations/` para guardar DNI, apellidos, nombres, `username`, estado, indicador de cambio obligatorio y versión de sesión. Validar el DNI como texto de ocho dígitos y el `username` como texto de 4 a 30 caracteres con letras sin tildes, números, punto y guion bajo. Normalizar el `username` a minúsculas antes de validarlo y guardarlo. Aplicar índices únicos en PostgreSQL para ambos campos y registrar el responsable y la fecha del alta y de la última modificación. Eliminar del andamiaje de Laravel los campos `name`, `email` y `email_verified_at`, y la tabla `password_reset_tokens`; actualizar `UserFactory` y `DatabaseSeeder` para que no dependan del correo electrónico.

2. **Roles y autorización** — Instalar `spatie/laravel-permission:^8.0`, publicar y ejecutar su migración y añadir el trait `HasRoles` al modelo `User`. Crear los roles `Administrador del Sistema`, `Secretario Académico` y `Docente` en `database/seeders/` con el guard `web` de forma idempotente. Asignar un único rol fijo por cuenta. Definir en `app/Policies/UserPolicy.php` las acciones reservadas al Administrador del Sistema y aplicar las comprobaciones en el servidor para cada operación.

3. **Inicio y cierre de sesión** — Configurar una página de ingreso por `username` y contraseña en `app/Filament/Pages/Auth/` y registrarla en `app/Providers/Filament/AdminPanelProvider.php`. Permitir el ingreso a cuentas activas y mostrar un mensaje genérico cuando se rechacen las credenciales. Activar un bloqueo de 60 segundos a partir del quinto fallo consecutivo. El contador se lleva por `username` normalizado; no se usa la IP de origen. Regenerar el identificador al iniciar sesión e invalidar la sesión actual al cerrarla.

4. **Vigencia de la sesión y cambio obligatorio** — Configurar sesiones en PostgreSQL con 60 minutos de inactividad: fijar `SESSION_LIFETIME=60` en `.env`, `.env.example` y el valor por defecto de `config/session.php`. Registrar middleware persistente en el panel para verificar el estado de la cuenta y la versión de sesión en cada solicitud protegida, incluidas las de Livewire. Mientras esté pendiente el cambio de contraseña, permitir únicamente completarlo o cerrar sesión.

5. **Gestión de cuentas** — Crear el recurso de usuarios en `app/Filament/Resources/` con listado paginado, búsqueda por DNI, nombres, apellidos y `username`, y filtros por rol y estado. Habilitar el alta, la edición, la activación, la desactivación y el restablecimiento de contraseña. Aplicar en el servicio las restricciones sobre la propia cuenta del administrador y sobre el último administrador activo. Conservar las cuentas desactivadas y revocar sus sesiones.

6. **Contraseñas temporales** — Generar una contraseña aleatoria de al menos 12 caracteres al crear una cuenta o restablecer su acceso. Guardar su hash y activar el cambio obligatorio en la misma operación. Mostrar la contraseña una sola vez al administrador para que la entregue por un medio privado. En un restablecimiento, incrementar la versión de sesión para revocar todas las sesiones previas.

7. **Perfil y cambio de contraseña** — Crear una página de perfil en `app/Filament/Pages/` para consultar los datos propios y cambiar la contraseña. En el cambio voluntario, verificar la contraseña actual. Para la nueva contraseña, aplicar el mínimo de 12 caracteres y admitir frases. Al guardar, actualizar el hash, el indicador de cambio obligatorio y la versión de sesión en una transacción. Renovar únicamente la sesión desde la que se hizo el cambio.

8. **Comandos de consola** — Crear en `app/Console/Commands/` un comando interactivo para dar de alta al primer administrador y otro para restablecer el acceso de un administrador en caso de emergencia. Reutilizar los servicios de cuentas, registrar el usuario del sistema operativo en el log de auditoría, dejar `created_by_id` y `updated_by_id` nulos y mostrar la contraseña temporal una sola vez en la terminal.

9. **Validación** — Cubrir con Pest en `tests/Feature/` el ingreso, los límites de tiempo, los permisos por rol, la unicidad de datos, el cambio obligatorio, la revocación de sesiones y la protección del último administrador. Ejecutar las pruebas contra la base PostgreSQL de pruebas y validar con `php artisan test --compact`, `vendor/bin/pint --test` y `npm run build`. Revisar los formularios y el listado en escritorio y móvil.

## Decisiones

- **Intentos por nombre de usuario normalizado** — Usar el mismo contador para las variantes en mayúsculas y minúsculas. Actualizarlo de forma atómica y reiniciarlo al autenticar correctamente o al vencer el bloqueo.
- **Revocación mediante una versión por usuario** — Guardar en cada sesión la versión con la que se autenticó. Así, una sesión revocada sigue siendo inválida tras reactivar la cuenta.
- **Bloqueo transaccional del rol de administrador** — Bloquear la fila del rol `Administrador del Sistema` con `lockForUpdate()` antes de contar los administradores activos y aplicar un cambio que pueda reducir ese número. Todas las operaciones que afecten ese conjunto deben usar el mismo bloqueo.
- **Sin correo electrónico** — El `username` es el identificador de acceso. No se almacenan correos ni se usa recuperación por email; se eliminan los campos y la tabla de resets del andamiaje de Laravel.
- **Bloqueo por username** — El contador se lleva por `username` normalizado, sin IP, para no bloquear redes compartidas y mantener el control por cuenta.
- **Autoría en terminal** — Los campos de autor son nullable; las operaciones de terminal registran el usuario del SO en el log de auditoría.
- **Spatie 8 con guard web** — Roles fijos, sin permisos personalizados; el paquete se instala como dependencia aprobada por el tech-stack.
- **Sesión de 60 minutos** — La expiración es por inactividad y se configura globalmente con `SESSION_LIFETIME=60`.

## Riesgos

- **Solicitudes desde pantallas que siguen abiertas** — Probar que una acción de Livewire se rechaza después de un restablecimiento o una desactivación, incluso si la pantalla se abrió con una sesión válida.
- **Cambios simultáneos entre administradores** — Probar con dos conexiones a PostgreSQL que dos administradores que intentan desactivarse entre sí dejan al menos una cuenta administradora activa.
- **Exposición de contraseñas temporales** — Entregar el valor únicamente en la respuesta inmediata de la operación o en la salida del comando autorizado. Verificar que quede fuera de los logs, la caché y el estado de Livewire.
- **Residuos del andamiaje de Laravel** — Verificar que no queden referencias a `name`, `email` o `password_reset_tokens` en el modelo, las migraciones, los factories, los seeders y las pruebas.
- **Bloqueo por username** — Probar que las variantes de mayúsculas/minúsculas comparten el contador y que el bloqueo expira a los 60 segundos.
- **Autoría en terminal** — Probar que el log registra el usuario del SO y que los campos de autor quedan nulos.