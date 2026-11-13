# 004 · Docentes, estudiantes y secciones

**Estado:** implementado ✅

## Qué hace

El Secretario Académico registra los perfiles docentes y las fichas de los estudiantes. Puede preparar las secciones, sus padrones y las asignaciones docentes de un periodo académico antes de activarlo.

Para crear una sección, selecciona el programa de estudio, uno de sus planes curriculares y el ciclo correspondiente. La sección se denomina «Única» si hay un solo grupo. Si hay dos, se denominan «A» y «B».

El sistema agrega automáticamente los cursos del ciclo seleccionado. Todos los cursos comparten el padrón de la sección y Secretaría asigna un docente responsable a cada curso.

## Por qué

Un padrón común evita cargar la misma lista en cada curso. Identificar juntos el programa y el plan permite distinguir planes con el mismo nombre. La asignación por curso permite que cada docente registre las calificaciones de los grupos a su cargo.

## Criterios de aceptación

- [x] El Secretario Académico puede crear un perfil docente vinculando una cuenta existente con rol `Docente`, creada por el Administrador del Sistema. El perfil toma el DNI, los apellidos y los nombres de esa cuenta.
- [x] La ficha del estudiante requiere DNI, apellido paterno, apellido materno y nombres. El DNI es único, se guarda como texto de ocho dígitos y se usa como N.° de matrícula.
- [x] Al crear una sección, el Secretario Académico selecciona el periodo académico y el programa de estudio. El selector de plan curricular muestra solo los planes del programa elegido. Si cambia de programa, se limpian las selecciones de plan y ciclo.
- [x] Después de elegir el plan curricular, el Secretario Académico selecciona un ciclo de ese plan y la denominación de la sección. En el listado y en la ficha de la sección se muestran juntos el nombre del programa y el del plan curricular.
- [x] Para un mismo periodo académico, plan curricular y ciclo, un solo grupo se identifica como `Única`. Al incorporar un segundo grupo, las dos secciones quedan identificadas como `A` y `B`, con un código distinto para cada grupo.
- [x] Al guardar una sección nueva, el sistema agrega automáticamente todos los cursos del ciclo elegido en el plan curricular seleccionado.
- [x] El Secretario Académico puede crear secciones, completar sus padrones y asignar docentes en un periodo futuro antes de activarlo.
- [x] El Secretario Académico puede buscar estudiantes registrados por DNI o nombre y agregarlos al padrón desde el sistema. Cada estudiante figura una sola vez en el padrón y aparece en todos los cursos de su sección.
- [x] Después de guardar el padrón, el sistema muestra a los estudiantes en orden alfabético por apellido paterno, luego por apellido materno y finalmente por nombres. Todos los cursos muestran el padrón en ese mismo orden.
- [x] Cada estudiante puede pertenecer a una sola sección por periodo académico. Secretaría puede trasladarlo dentro del mismo periodo antes de que tenga su primera calificación en la sección de origen. El traslado lo retira del padrón de origen y lo incorpora al de destino en una sola operación.
- [x] Cada curso programado admite un docente responsable por sección. Un mismo curso puede tener responsables distintos en las secciones `A` y `B` del mismo periodo.
- [x] Una sección puede guardarse con cursos pendientes de asignación. Cada curso pendiente muestra «Docente por asignar» y requiere un responsable para habilitar el registro de notas.
- [x] El Secretario Académico puede reasignar un curso mientras esté abierto. El permiso de registrar y editar calificaciones pasa al nuevo docente, que continúa con las notas ya guardadas.

## Fuera de alcance

- Importación masiva de estudiantes o padrones desde Excel.
- Trámite institucional de matrícula.
- Configuración de competencias, registro y cierre de calificaciones, y exportación de reportes.