# 007 · Cierre y consulta de resultados

**Estado:** implementado ✅

## Qué hace

El Secretario Académico revisa y cierra las notas por curso, sección y periodo, y consulta el resumen semestral de cada estudiante. Si un curso cerrado requiere una corrección, Secretaría solicita la reapertura y el Administrador del Sistema decide si la autoriza.

## Por qué

El cierre valida que las calificaciones estén completas antes de consolidar el semestre. El resumen reúne los resultados que servirán de base para el acta y la boleta.

## Cálculo del resumen semestral

| Dato por estudiante | Cálculo |
|---|---|
| Puntaje por curso | Nota vigesimal del curso × créditos del curso. |
| Puntaje semestral | Suma de los puntajes de todos los cursos de la sección. |
| Créditos del semestre | Suma de los créditos de todos los cursos de la sección. |
| Promedio semestral | Puntaje semestral dividido entre los créditos del semestre, redondeado a tres decimales. |
| Porcentaje de créditos aprobados | Suma de los créditos de los cursos con nota de 11 o más, dividida entre los créditos del semestre y multiplicada por 100. |

| Porcentaje de créditos aprobados | Condición semestral |
|---|---|
| 100 % | Promovido |
| Mayor que 75 % y menor que 100 % | Recuperación |
| 75 % o menos | Repitencia |

## Criterios de aceptación

### Revisión y cierre

- [x] Secretaría puede consultar los cursos de una sección por periodo y ver el estado de cierre de cada uno.
- [x] Solo el Secretario Académico puede cerrar un curso. El sistema permite el cierre cuando todos los estudiantes del padrón tienen calificados todos los criterios configurados. Si queda alguna nota pendiente, identifica al estudiante y al criterio, y bloquea el cierre.
- [x] El cierre se aplica al curso, sección y periodo seleccionados. El docente responsable puede consultar las notas cerradas en modo de solo lectura.

### Reapertura

- [x] Secretaría puede solicitar la reapertura de un curso cerrado del periodo activo.
- [x] Solo el Administrador del Sistema puede aprobar o rechazar la solicitud. El sistema verifica que el periodo siga activo al aprobar y reabre el curso de inmediato. El rechazo deja el curso cerrado.
- [x] El docente responsable puede corregir las notas del curso reabierto según las reglas de la 006. Secretaría puede volver a cerrarlo cuando se cumplan las condiciones de cierre.

### Consulta del resumen

- [x] Secretaría puede consultar los resultados de cada curso cerrado, incluidos el nivel final, la nota vigesimal y el puntaje por curso.
- [x] El resumen semestral de cada estudiante se habilita al cerrar todos los cursos de su sección en el periodo seleccionado. Si queda algún curso abierto o se reabre uno, el resumen muestra «Pendiente».
- [x] Al cerrar nuevamente el último curso abierto, el sistema presenta el resumen con las notas vigentes del cierre.
- [x] Con una nota de `15` en un curso de tres créditos y una nota de `9` en otro de un crédito, el sistema obtiene un puntaje semestral de `54`, un promedio de `13.500` y la condición «Repitencia», que corresponde al `75 %` de créditos aprobados.

## Fuera de alcance

- Registro y cálculo de calificaciones por criterio y nota final del curso, definidos en [006 · Registro y cálculo de calificaciones](../006-registro-y-calculo-de-calificaciones/spec.md).
- Exportaciones institucionales en Excel, definidas en [008 · Exportaciones institucionales en Excel](../008-exportaciones-institucionales-en-excel/spec.md).