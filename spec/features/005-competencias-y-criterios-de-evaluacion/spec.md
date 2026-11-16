# 005 · Competencias y criterios de evaluación

**Estado:** implementado ✅

## Qué hace

El docente responsable configura cuántas competencias evaluará en cada curso asignado y cuántos criterios tendrá cada competencia. Puede preparar la configuración desde que Secretaría Académica le asigna el curso, incluso antes de que se active el periodo.

## Por qué

El registro de notas necesita mostrar los criterios que se evaluarán en cada curso. Fijar la configuración al guardar la primera calificación permite usar la misma estructura de evaluación para todos los estudiantes de la sección.

## Criterios de aceptación

- [x] Solo el docente responsable vigente puede crear o modificar la configuración del curso asignado. El sistema rechaza los cambios solicitados por Secretaría Académica, el Administrador del Sistema u otro docente.
- [x] La configuración se guarda por curso, sección y periodo académico. Las secciones `A` y `B` pueden usar cantidades distintas para el mismo curso.
- [x] El docente puede configurar un curso asignado en un periodo futuro antes de que se active.
- [x] El docente selecciona de una a tres competencias y, para cada una, de uno a tres criterios de forma independiente. Por ejemplo, la primera competencia puede tener tres criterios y la segunda, uno.
- [x] El sistema guarda la configuración cuando todas las cantidades están completas y dentro de los rangos permitidos. Genera etiquetas consecutivas como «Competencia 1» y «Criterio 1», y numera los criterios dentro de cada competencia.
- [x] La configuración completa es un requisito para registrar calificaciones. El registro de notas utiliza únicamente las competencias y los criterios configurados para ese curso.
- [x] Las cantidades se pueden editar hasta antes de guardar la primera calificación de cualquier estudiante en el curso. Desde ese momento, la configuración queda disponible para consulta.
- [x] Si se reasigna el curso, el nuevo docente responsable puede consultar la configuración guardada y editarla mientras el curso siga sin calificaciones registradas.

## Fuera de alcance

- Asignación y reasignación de docentes, definidas en [004 · Docentes, estudiantes y secciones](../004-docentes-estudiantes-y-secciones/spec.md).
- Captura de niveles de logro y cálculo de notas, definidos en [006 · Registro y cálculo de calificaciones](../006-registro-y-calculo-de-calificaciones/spec.md).