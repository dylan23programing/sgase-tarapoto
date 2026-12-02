# 008 · Exportaciones institucionales en Excel

**Estado:** implementado ✅

## Qué hace

El Secretario Académico genera y descarga el acta consolidada por programa, periodo, ciclo y sección, y la boleta individual por estudiante y periodo académico.

Los documentos usan las plantillas institucionales, las calificaciones y los créditos guardados en el cierre, y el resumen semestral. Se pueden generar para el periodo activo y para periodos anteriores. El formato se amplía cuando la cantidad de estudiantes o cursos supera los espacios de la plantilla.

## Por qué

La exportación evita trasladar manualmente las notas a los documentos institucionales. El acta y la boleta muestran los mismos resultados que Secretaría consulta después del cierre.

## Criterios de aceptación

- [ ] Solo el Secretario Académico puede generar y descargar los archivos. El sistema comprueba este permiso tanto al solicitar la generación como al descargar.
- [ ] Secretaría puede seleccionar el programa de estudio, periodo, ciclo y sección para generar el acta consolidada. El selector identifica también el plan curricular al que pertenece cada sección.
- [ ] El acta incluye a todos los estudiantes del padrón, ordenados por apellido paterno, apellido materno y nombres. Muestra los cursos de la sección con su nivel final, nota vigesimal, créditos y puntaje ponderado.
- [ ] Secretaría puede seleccionar un estudiante y un periodo para descargar su boleta individual. La boleta incluye los cursos de la sección a la que pertenece en ese periodo y sus resultados.
- [ ] Ambos documentos usan el DNI como N.° de matrícula y conservan sus ocho dígitos, incluidos los ceros iniciales.
- [ ] El acta y la boleta muestran el puntaje semestral, los créditos del semestre, el promedio a tres decimales y la condición semestral calculados según la 007.
- [ ] La generación se habilita cuando todos los cursos de la sección están cerrados y tienen resultados completos para el padrón. Si falta algún cierre o resultado, el sistema identifica el curso que impide generar el documento.
- [ ] Si se reabre un curso, la generación del acta y de las boletas de esa sección queda pendiente. Después del nuevo cierre, las siguientes descargas incorporan los resultados actualizados.
- [ ] Secretaría puede generar los documentos del periodo activo y de periodos anteriores que cumplan las condiciones de cierre.
- [ ] Los archivos se descargan en formato `.xlsx` y conservan los encabezados, estilos y estructura de las plantillas institucionales.
- [ ] Si se supera la capacidad de la plantilla, el acta agrega las filas de estudiantes y las columnas de cursos necesarias, y la boleta agrega las filas de cursos necesarias. Los totales incluyen todos los cursos y la configuración de impresión permite visualizar el contenido completo.
- [ ] Cada archivo generado puede abrirse de forma independiente y muestra resultados coincidentes con la consulta de la 007 para el mismo estudiante, sección y periodo.

## Fuera de alcance

- Registro y corrección de calificaciones, definidos en [006 · Registro y cálculo de calificaciones](../006-registro-y-calculo-de-calificaciones/spec.md).
- Cierre, reapertura y cálculo del resumen semestral, definidos en [007 · Cierre y consulta de resultados](../007-cierre-y-consulta-de-resultados/spec.md).
- Descarga masiva de boletas por sección.