# 006 · Registro y cálculo de calificaciones

**Estado:** implementado ✅

## Qué hace

El docente responsable registra y corrige las calificaciones por criterio en la matriz de su curso asignado. Puede guardar avances y ver el nivel final, la nota vigesimal y la condición de cada estudiante cuando complete su evaluación.

## Por qué

El sistema reemplaza el cálculo manual del registro auxiliar y aplica la misma escala en todos los cursos. Los criterios pendientes permiten al docente retomar el registro y saber qué estudiantes aún requieren calificación.

## Reglas de cálculo

El sistema calcula los resultados por competencia y curso cuando el estudiante tiene una calificación guardada en todos sus criterios configurados.

| Nivel | Valor | Promedio de competencia o `Val` |
|---|---:|---:|
| `PI` | 1 | De 1.0 a 1.9 |
| `I` | 2 | De 2.0 a 2.9 |
| `P` | 3 | De 3.0 a 3.9 |
| `L` | 4 | De 4.0 a 4.9 |
| `D` | 5 | 5.0 |

1. **Competencia** — Convertir los niveles de sus criterios a valores del 1 al 5. Promediar los valores, redondear a un decimal y obtener el nivel de la competencia según la tabla.
2. **Curso** — Convertir el nivel de cada competencia configurada a su valor entero. Promediar esos valores con el mismo peso y redondear a un decimal para obtener `Val`. Usar `Val` para determinar el nivel final y la nota vigesimal.
3. **Condición** — Asignar «Aprobado» a una nota de 11 a 20 y «Desaprobado» a una nota de 1 a 10.

Para obtener la nota vigesimal, aplicar la primera condición que cumpla `Val`, en el orden de la tabla.

| Condición | Nota final |
|---|---:|
| `Val = 5.0` | 20 |
| `Val > 4.5` | 18 |
| `Val > 4.1` | 16 |
| `Val > 3.9` | 15 |
| `Val > 3.5` | 13 |
| `Val > 3.2` | 12 |
| `Val > 2.9` | 11 |
| `Val > 2.5` | 9 |
| `Val > 2.1` | 7 |
| `Val > 1.9` | 6 |
| `Val > 1.5` | 4 |
| `Val > 1.1` | 2 |
| En cualquier otro caso | 1 |

## Criterios de aceptación

- [x] Solo el docente responsable vigente puede registrar o corregir calificaciones en un curso asignado. Al guardar, el sistema verifica que el periodo esté activo, que el curso esté abierto y que la evaluación esté configurada.
- [x] La matriz muestra el padrón de la sección en el orden alfabético de la 004 y únicamente los criterios configurados para el curso en la 005.
- [x] Cada criterio permite seleccionar `PI`, `I`, `P`, `L`, `D` o «Pendiente». El docente confirma las celdas editadas con «Guardar avances», aunque queden criterios pendientes.
- [x] Si un estudiante tiene algún criterio pendiente, sus resultados por competencia y curso quedan pendientes. Al guardar su último criterio, el sistema calcula todos sus resultados y muestra en la matriz únicamente el nivel final, la nota vigesimal y la condición como columnas de resultado.
- [x] Con promedios de competencia de `4.7` y `5.0`, el sistema usa los valores `4` y `5`, obtiene `Val = 4.5` y muestra nivel `L`, nota `16` y condición «Aprobado».
- [x] Con `D` en todos los criterios, el sistema obtiene `Val = 5.0` y muestra nivel `D`, nota `20` y condición «Aprobado» para cursos de una, dos o tres competencias.
- [x] Si el docente corrige un nivel y la evaluación del estudiante sigue completa, el sistema recalcula los resultados al guardar. Si devuelve un criterio a «Pendiente», se retira esa calificación y los resultados del estudiante vuelven a quedar pendientes.
- [x] Si después de guardar quedan cero calificaciones entre todos los estudiantes y criterios del curso, la sección y el periodo, el docente responsable puede volver a «Configurar evaluación». Mientras quede al menos una calificación guardada, la configuración está disponible solo para consulta.
- [x] Al guardar la primera calificación de un estudiante, se aplica la regla de traslado definida en [004 · Docentes, estudiantes y secciones](../004-docentes-estudiantes-y-secciones/spec.md).
- [x] El sistema registra quién realizó el último cambio y en qué fecha y hora para cada criterio del estudiante, incluido el cambio a «Pendiente».
- [x] El docente responsable puede consultar las notas guardadas en modo de solo lectura cuando su curso esté cerrado o el periodo haya terminado.

## Fuera de alcance

- Cierre, reapertura y consulta consolidada de resultados, definidos en [007 · Cierre y consulta de resultados](../007-cierre-y-consulta-de-resultados/spec.md).
- Generación del acta consolidada y la boleta de notas, definida en [008 · Exportaciones institucionales en Excel](../008-exportaciones-institucionales-en-excel/spec.md).