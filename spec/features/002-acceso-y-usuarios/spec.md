# 002 · Acceso y usuarios

**Estado:** implementada ✅ — validada con PostgreSQL 16.15

## Qué hace

El personal autorizado de la EESPP Tarapoto puede iniciar sesión con su nombre de usuario y contraseña, consultar su perfil, cambiar su contraseña y cerrar sesión. El Administrador del Sistema puede crear y editar cuentas, asignar roles, activar o desactivar usuarios y restablecer contraseñas.

## Por qué

Cada persona necesita acceder con su propia cuenta y realizar las acciones que le corresponden. La gestión centralizada permite retirar el acceso cuando corresponde y saber quién creó o modificó cada cuenta.

## Reglas de negocio

1. **Acceso institucional** — Solo el personal con una cuenta activa puede ingresar. El inicio de sesión utiliza `username` y contraseña. No se usa correo electrónico ni recuperación por email.
2. **Datos de la cuenta** — Son obligatorios el DNI, el apellido paterno, el apellido materno, los nombres, el `username` y el rol. El DNI es único y se guarda como texto de exactamente ocho dígitos para conservar ceros iniciales. No se almacena correo electrónico.
3. **Nombre de usuario** — El Administrador ingresa el `username` manualmente. Debe tener entre 4 y 30 caracteres y admite letras de `a` a `z`, números, puntos y guiones bajos. Se normaliza a minúsculas antes de comprobar su unicidad.
4. **Roles y permisos** — Cada cuenta tiene un único rol entre Administrador del Sistema, Secretario Académico y Docente. Los permisos son fijos y se verifican en el servidor para cada acción.
5. **Administración de cuentas** — Solo el Administrador puede crear, editar, activar o desactivar cuentas y restablecer contraseñas de otros usuarios. Las cuentas nuevas quedan activas. La desactivación conserva el registro e invalida las sesiones abiertas.
6. **Protección del acceso administrativo** — Solo otro Administrador puede desactivar la cuenta de un Administrador o cambiarle el rol. El sistema debe conservar al menos un Administrador activo, incluso ante operaciones simultáneas.
7. **Contraseña temporal** — Al crear una cuenta o restablecer su contraseña, el sistema genera una temporal y la muestra una sola vez al Administrador para su entrega privada. El usuario debe cambiarla antes de acceder a las funciones del sistema. La aplicación guarda únicamente el hash de la contraseña.
8. **Perfil y cambio de contraseña** — Cada usuario puede consultar sus datos y cambiar su contraseña proporcionando la actual. La longitud mínima es de 12 caracteres, también para las temporales. El cambio voluntario conserva la sesión actual e invalida las demás. El restablecimiento administrativo invalida todas las sesiones anteriores.
9. **Intentos y sesiones** — El contador de intentos se lleva por `username` normalizado, sin distinguir mayúsculas de minúsculas ni la IP de origen. Al quinto intento fallido, se bloquea el ingreso durante un minuto. Se permiten sesiones simultáneas y cada sesión vence tras 60 minutos de inactividad.
10. **Trazabilidad** — Cada cuenta registra quién la creó y quién la modificó por última vez, con sus respectivas fechas. En las operaciones de terminal no existe una cuenta creadora: los campos de autor quedan vacíos y se registra el usuario del sistema operativo en el log de auditoría.
11. **Alta inicial y recuperación administrativa** — El personal técnico autorizado puede crear al primer Administrador y recuperar el acceso administrativo desde una terminal. En ambos casos se genera una contraseña temporal con cambio obligatorio.

## Criterios de aceptación

- [x] Una cuenta activa puede iniciar sesión con su `username` y contraseña válidos. Las credenciales incorrectas muestran un mensaje genérico.
- [x] El alta, el ingreso y la recuperación de acceso no solicitan ni usan correo electrónico.
- [x] Tras cinco intentos fallidos, el sistema rechaza nuevos intentos durante un minuto y vuelve a permitirlos al finalizar ese plazo.
- [x] Las variantes en mayúsculas y minúsculas del mismo `username` comparten el mismo contador de intentos.
- [x] Al cerrar sesión o superar los 60 minutos de inactividad, el usuario debe volver a autenticarse para acceder a una página privada.
- [x] El Secretario Académico y el Docente reciben una denegación al intentar administrar cuentas, incluso mediante una URL directa.
- [x] Al crear o editar una cuenta, el sistema valida los datos obligatorios, el formato y la unicidad del DNI y del `username`. Un DNI válido que comienza con cero conserva ese dígito.
- [x] Un `username` ingresado con mayúsculas se guarda en minúsculas. El sistema rechaza otro que solo difiera en el uso de mayúsculas.
- [x] El Administrador puede consultar el listado paginado, buscar por DNI, nombres, apellidos o `username`, y filtrar por rol y estado.
- [x] Al desactivar una cuenta, su registro permanece disponible para consulta administrativa y sus sesiones abiertas pierden acceso.
- [x] Un Administrador recibe una denegación al intentar desactivar su propia cuenta o cambiar su propio rol, aunque haya otros Administradores activos.
- [x] El sistema rechaza las operaciones que dejarían el sistema sin Administradores activos, incluso si se solicitan al mismo tiempo.
- [x] Al crear una cuenta o restablecer su contraseña, la temporal se muestra una sola vez. Hasta que el usuario la cambie, el sistema lo dirige a la pantalla de cambio obligatorio, incluso al abrir una URL privada directamente.
- [x] El cambio voluntario exige la contraseña actual y una nueva de al menos 12 caracteres. Si el usuario tiene dos sesiones, solo la sesión desde la que hizo el cambio conserva acceso.
- [x] Tras un restablecimiento administrativo, todas las sesiones anteriores quedan invalidadas.
- [x] Después de crear o editar una cuenta, se puede verificar quién realizó la acción y cuándo.
- [x] Las operaciones de terminal registran el usuario del sistema operativo en el log de auditoría.
- [x] El personal técnico puede crear al primer Administrador y recuperar el acceso desde la terminal. La cuenta puede iniciar sesión después de establecer su nueva contraseña.
- [x] Las pantallas de acceso, perfil y administración de cuentas se pueden usar en escritorio y móvil y presentan mensajes en español.

## Fuera de alcance

El alcance se limita a las cuentas del personal institucional, el acceso al panel y la recuperación de contraseñas mediante credenciales temporales. Quedan fuera la recuperación por correo electrónico, la autenticación de dos factores, el registro público y el portal estudiantil.