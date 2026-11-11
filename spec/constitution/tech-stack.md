# Tech stack y convenciones

## Tecnologías

- **Lenguaje** — PHP 8.4. La configuración inicial se validó con PHP 8.4.27.
- **Framework** — Laravel 13 como aplicación monolítica. Versión validada en la configuración inicial: `13.42.0`.
- **Panel web** — Filament `5.11.2` con Livewire `4.4.8`. El panel institucional se sirve en `/admin`.
- **Recursos frontend** — Tailwind CSS `4.1.18`, Vite `7.3.8` y `laravel-vite-plugin` `2.1.0`.
- **Herramientas** — Composer 2, Node.js 24 LTS administrado con NVM, npm y Git. Las dependencias instaladas se registran en `composer.lock` y `package-lock.json`.
- **Base de datos** — PostgreSQL con Eloquent y migraciones de Laravel. En Ubuntu sobre WSL 2 se usan `sga_tarapoto` para desarrollo y `sga_tarapoto_test` para pruebas.
- **Pruebas y formato** — Pest `5.3.5` para las pruebas y Laravel Pint para el estilo del código PHP.
- **Acceso y permisos · 002** — Autenticación de Laravel integrada con Filament, con ingreso mediante `username` y contraseña. Spatie Laravel Permission 8 gestiona los roles y las Policies de Laravel autorizan las acciones sobre los registros.
- **Exportaciones · 008** — PhpSpreadsheet 5 para llenar las plantillas Excel del acta consolidada y la boleta de notas.
- **Entorno local** — Windows con Ubuntu en WSL 2. La aplicación usa el idioma `es` y la zona horaria `America/Lima`.
- **Despliegue previsto** — Laravel Cloud desde GitHub, con PHP 8.4, PostgreSQL administrado, HTTPS y respaldos de la base de datos.

## Archivos / módulos clave

La aplicación Laravel está en la raíz del repositorio, donde se encuentran `artisan`, `composer.json` y `package.json`.

- `app/Providers/Filament/` — Configuración del panel institucional.
- `app/Models/` — Modelos Eloquent y relaciones entre entidades.
- `app/Filament/Resources/` y `app/Filament/Pages/` — Ubicaciones previstas para los formularios, las tablas y las pantallas propias del panel.
- `app/Services/Academico/` y `app/Services/Exportaciones/` — Ubicaciones previstas para los cálculos académicos y la generación de archivos Excel.
- `database/migrations/` y `database/seeders/` — Estructura de la base de datos y datos iniciales.
- `resources/css/` — Estilos de la aplicación y del tema de Filament.
- `resources/plantillas/` — Ubicación prevista para las plantillas limpias del acta y la boleta.
- `tests/Unit/` y `tests/Feature/` — Pruebas unitarias y de los flujos del sistema.

## Comandos

Ejecutar desde la raíz del repositorio en WSL 2.

| Comando | Uso |
| --- | --- |
| `composer install` y `npm ci` | Instalan las dependencias según los archivos de bloqueo. |
| `php artisan serve` | Inicia Laravel. El acceso al panel está en `http://127.0.0.1:8000/admin/login`. |
| `source ~/.nvm/nvm.sh && nvm use 24 && npm run dev` | Inicia Vite en otra terminal al trabajar con CSS o JavaScript. |
| `php artisan migrate` | Aplica las migraciones a la base configurada. |
| `php artisan test --compact` | Ejecuta las pruebas con la base `sga_tarapoto_test`. |
| `vendor/bin/pint --test` | Comprueba el estilo del código PHP. |
| `npm run build` | Compila los recursos frontend para producción. |

En el despliegue previsto, la compilación ejecuta `composer install --no-dev`, `npm ci` y `npm run build`. Las migraciones revisadas se aplican con `php artisan migrate --force`.

## Modelo de datos / dominio

- **Usuarios** — Cada cuenta institucional tiene un único rol entre Administrador del Sistema, Secretario Académico y Docente.
- **Estructura académica** — Los planes curriculares organizan los cursos de cada programa. Cada sección tiene un padrón de estudiantes para el periodo correspondiente.
- **Asignación docente** — Cada asignación vincula a un docente con un **curso, una sección y un periodo académico**. Los cursos de una misma sección pueden tener docentes distintos.
- **Calificaciones** — Cada curso admite de una a tres competencias. El docente registra el nivel de logro de cada estudiante por criterio dentro de su asignación.
- **Cierre y exportación** — Secretaría Académica verifica y cierra las notas por curso y sección. El acta consolida resultados por programa, periodo, ciclo y sección. La boleta presenta los resultados por estudiante y periodo. Ambos documentos se generan con calificaciones cerradas.

## Convenciones

- Usar español para la interfaz, los mensajes y los nombres propios del dominio. Seguir las convenciones de Laravel y Filament para los componentes del framework.
- Usar `PascalCase` para clases, `camelCase` para métodos y variables y `snake_case` para tablas y columnas.
- Reutilizar los recursos nativos de Filament para los formularios y listados. Usar componentes propios de Livewire cuando el flujo lo requiera, como en la cuadrícula de notas.
- Centralizar los cálculos académicos en servicios PHP. Definir las fórmulas, escalas y redondeos en los requisitos de la feature correspondiente.
- Validar las entradas y autorizar las acciones en el servidor. Usar restricciones de base de datos y transacciones cuando una operación deba completarse como un todo.
- Usar datos ficticios en las pruebas. Cubrir los cálculos y sus límites con pruebas unitarias y los permisos, cierres y exportaciones con pruebas de funcionalidad.

## Estilo visual

- **Tema** — Interfaz clara con el azul primario del panel actual de SGA Tarapoto.
- **Tipografía** — Usar la tipografía base del tema de Filament.
- **Navegación** — Menú lateral con opciones agrupadas por función y visibles según el rol.
- **Adaptación** — Formularios y consultas adaptables a pantallas pequeñas. La cuadrícula de calificaciones prioriza el escritorio y admite desplazamiento horizontal.
- **Accesibilidad** — Etiquetas visibles, contraste suficiente, foco de teclado y mensajes de estado comprensibles.

## Límites duros

- El acceso al panel se reserva al personal institucional autorizado. El docente registra notas en las combinaciones de curso, sección y periodo que tiene asignadas.
- Las calificaciones cerradas solo se modifican tras una reapertura autorizada por el Administrador del Sistema.
- La raíz pública del servidor es `public/`. Las plantillas y los documentos académicos se guardan en rutas privadas y su descarga requiere autorización.
- Las plantillas versionadas contienen únicamente el formato institucional limpio. Las credenciales y claves se configuran en cada entorno y el repositorio incluye `.env.example` con valores de ejemplo.
- Producción opera con `APP_DEBUG=false`. Las operaciones destructivas sobre datos institucionales requieren respaldo y autorización expresa.