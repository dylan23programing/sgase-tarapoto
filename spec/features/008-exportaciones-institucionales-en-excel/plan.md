# 008 · Exportaciones institucionales en Excel — Plan

## Enfoque

Generar los archivos desde las plantillas institucionales con PhpSpreadsheet, reutilizando los resultados y los créditos guardados en el cierre de la 007. Ampliar las filas y los bloques de cursos cuando sea necesario y entregar cada archivo mediante una descarga autorizada para Secretaría Académica.

La implementación sigue [spec.md](spec.md) y [tech-stack.md](../../constitution/tech-stack.md).

## Implementación

1. **Preparación de plantillas** — Guardar versiones limpias en `resources/plantillas/`. Retirar los datos de ejemplo y sustituir las referencias a otros libros por campos que complete el sistema. Identificar las celdas de encabezado, las filas de estudiantes, los bloques de cursos, los totales y las áreas de impresión.

2. **Consulta de resultados** — Centralizar en `app/Services/Exportaciones/` la obtención de los datos necesarios. Validar que la sección corresponda al programa, plan, periodo y ciclo seleccionados, y que el estudiante de la boleta pertenezca a su padrón. Obtener una copia consistente de los resultados y comprobar que todos los cursos estén cerrados y completos. Identificar el curso que impide exportar cuando falle esta comprobación.

3. **Acta consolidada** — Implementar `ExportarActaService` en `app/Services/Exportaciones/`. Completar los encabezados, el padrón ordenado según la 004 y los resultados de todos los cursos. Escribir el nivel final, la nota vigesimal, los créditos del cierre y el puntaje por curso. Obtener los totales y la condición semestral mediante el servicio de la 007.

4. **Boleta individual** — Implementar `ExportarBoletaService` en `app/Services/Exportaciones/`. Completar la plantilla con los datos del estudiante y su periodo seleccionado, los cursos de su sección y el resumen semestral. Escribir el DNI como texto para conservar sus ocho dígitos y aplicar formato de tres decimales al promedio.

5. **Ampliación e impresión** — En cada exportador, insertar las filas adicionales y reproducir los estilos, alturas y combinaciones de celdas de las filas modelo. En el acta, ampliar los bloques de columnas de cursos y desplazar el resumen semestral según corresponda. Actualizar las áreas de impresión, los encabezados repetidos y los saltos de página para mantener legibles los documentos ampliados.

6. **Descarga y permisos** — Crear las acciones de descarga en `app/Http/Controllers/` y sus rutas autenticadas en `routes/web.php`. Autorizar exclusivamente al Secretario Académico. Generar un archivo temporal exclusivo por solicitud en `storage/app/private/exportaciones/`. Antes de entregarlo, volver a comprobar los permisos, los cierres y la completitud de los resultados. Si los cierres cambiaron durante la generación, informar y permitir un nuevo intento. Limpiar los temporales después del envío o de un error.

7. **Interfaz** — Agregar en la consulta de resultados de Secretaría las acciones «Descargar acta» y «Descargar boleta». Identificar las secciones con su programa y plan curricular, y permitir elegir periodos anteriores. Mostrar el motivo cuando la generación esté pendiente por falta de cierre o resultados.

8. **Validación** — Probar en `tests/Feature/` los permisos, los filtros, las descargas individuales y la correspondencia con los resultados de la 007. Abrir los archivos generados para comprobar valores, tipos de celda y formato del promedio. Cubrir padrones y cantidades de cursos que superen la capacidad original, así como una reapertura y un nuevo cierre. Revisar en Excel la presentación y la vista de impresión de ambos documentos. Ejecutar `vendor/bin/pint --format agent`, `php artisan test --compact` contra PostgreSQL de pruebas y `npm run build`.

## Decisiones

- **Resultados escritos como valores** — Completar las notas y los totales con los resultados calculados por el sistema para que el documento muestre los mismos valores que la consulta de la 007.
- **Generación por solicitud** — Construir cada descarga con los cierres vigentes del periodo elegido, incluidos los periodos anteriores.
- **Plantillas versionadas** — Mantener los formatos institucionales junto al código permite revisar sus cambios y probar el mapeo de celdas.
- **Identificadores como texto** — Escribir el DNI y los textos institucionales con tipos explícitos. Aplicar formatos numéricos a notas, créditos, puntajes y promedios.

## Riesgos

- **Desplazamiento de encabezados o totales** — Probar la ampliación con varias cantidades de cursos y estudiantes, y comprobar que cada resultado permanezca bajo su curso y cada total incluya todos los cursos.
- **Reapertura durante la generación** — Comparar las marcas de cierre capturadas con las vigentes antes de entregar el archivo. Una diferencia obliga a generar nuevamente.
- **Pérdida de legibilidad al imprimir** — Distribuir el contenido ampliado entre páginas y repetir los encabezados necesarios. Verificar que nombres, notas y totales se impriman completos.