---
titulo: Cálculo de notas y escala
roles: docente
preguntas: ¿Cómo se calcula la nota final de un estudiante? | ¿Qué significa PI, I, P, L y D? | ¿Cuándo se aprueba o desaprueba un curso?
---

## Escala de niveles

Los niveles se convierten a valores: **PI** = 1, **I** = 2, **P** = 3, **L** = 4 y **D** = 5. En una competencia se promedian los valores de sus criterios y se redondea a un decimal para obtener el nivel de la competencia. Luego se convierten los niveles de las competencias configuradas a valores y se promedian con el mismo peso; ese promedio redondeado a un decimal es `Val`.

## Nivel final y nota vigesimal

El nivel final se determina según `Val`: **PI** de 1.0 a 1.9, **I** de 2.0 a 2.9, **P** de 3.0 a 3.9, **L** de 4.0 a 4.9 y **D** = 5.0. La nota vigesimal se obtiene de `Val`: 20 si es 5.0; 18 si es mayor que 4.5; 16 si es mayor que 4.1; 15 si es mayor que 3.9; 13 si es mayor que 3.5; 12 si es mayor que 3.2; 11 si es mayor que 2.9; 9 si es mayor que 2.5; 7 si es mayor que 2.1; 6 si es mayor que 1.9; 4 si es mayor que 1.5; 2 si es mayor que 1.1; y 1 en cualquier otro caso.

## Condición del curso

La condición es **Aprobado** con una nota de 11 a 20 y **Desaprobado** con una nota de 1 a 10. Si un estudiante tiene algún criterio pendiente, sus resultados por competencia y curso permanecen pendientes.
