# Roadmap

El objetivo del sistema de la **EESPP Tarapoto** es registrar y calcular las calificaciones desde la web y permitir que Secretaría Académica genere el acta consolidada y la boleta de notas en Excel a partir de resultados cerrados.

## Hecho ✅

1. **[001 · Configuración inicial](../features/001-configuracion-inicial/)** — Preparó la aplicación Laravel, el panel Filament y las herramientas de desarrollo en WSL 2. La conexión, las migraciones y las pruebas se validaron con PostgreSQL 16.15 en `sga_tarapoto` y `sga_tarapoto_test`.
2. **[002 · Acceso y usuarios](../features/002-acceso-y-usuarios/)** — Habilitó el ingreso con nombre de usuario y contraseña, la gestión de cuentas con roles fijos, el bloqueo por intentos fallidos y el restablecimiento mediante contraseñas temporales con cambio obligatorio.
3. **[003 · Estructura académica básica](../features/003-estructura-academica-basica/)** — Organizó los programas de estudio, sus planes curriculares, los cursos con sus ciclos y créditos, y los periodos académicos con vigencia y activación controladas.
4. **[004 · Docentes, estudiantes y secciones](../features/004-docentes-estudiantes-secciones/)** — Registró docentes y estudiantes, vinculó el padrón a cada sección y asignó al docente responsable de cada curso que se dicta en esa sección durante el periodo académico.
5. **[005 · Competencias y criterios de evaluación](../features/005-competencias-y-criterios-de-evaluacion/)** — Permitió al docente responsable configurar de una a tres competencias y de uno a tres criterios por competencia en cada curso asignado, bloqueando la edición tras la primera calificación.

## Siguiente 🔜

6. **[006 · Registro y cálculo de calificaciones](../features/006-registro-y-calculo-de-calificaciones/)** — Permitir que los docentes registren PI, I, P, L o D por criterio en sus cursos asignados y calcular los resultados por competencia y curso, identificando las notas pendientes.

## Backlog / ideas 💡

- **[007 · Cierre y consulta de resultados](../features/007-cierre-y-consulta-de-resultados/)** — Permitir que Secretaría Académica revise y cierre las notas por curso y sección, consulte el resumen semestral y gestione las reaperturas autorizadas por el Administrador del Sistema.
- **[008 · Exportaciones institucionales en Excel](../features/008-exportaciones-institucionales-en-excel/)** — Generar el acta consolidada por programa, periodo, ciclo y sección, y la boleta por estudiante y periodo, usando las plantillas institucionales y las calificaciones cerradas.
- **[009 · Validación final y despliegue](../features/009-validacion-final-y-despliegue/)** — Probar el flujo completo con una sección ficticia, comprobar que ambos reportes muestran las mismas notas por curso y publicar el sistema en Laravel Cloud con PostgreSQL y respaldos.

> Cada feature se documenta en `spec/features/NNN-nombre-feature/` con `spec.md`, `plan.md` y `tasks.md` antes de implementar. Pasa a **Hecho ✅** cuando cumple sus criterios de aceptación y sus validaciones.