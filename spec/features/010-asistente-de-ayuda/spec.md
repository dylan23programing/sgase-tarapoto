# 010 · Asistente de ayuda RAG

**Estado:** implementada ✅

## Qué hace

El Secretario Académico y el Docente cuentan con un asistente de ayuda dentro del panel que responde en español consultas sobre los procedimientos del sistema. El asistente recupera fragmentos de artículos de ayuda escritos para su rol y genera una respuesta con IA cuando el proveedor gratuito está disponible; si no hay clave, cuota o conexión, responde con los procedimientos recuperados en modo local.

El asistente solo devuelve ayuda sobre procedimientos de Secretaría Académica o Docencia. No consulta datos académicos, estudiantes, calificaciones almacenadas ni información del Administrador del Sistema.

## Por qué

Secretaría Académica y Docencia necesitan una guía rápida y disponible dentro del sistema. Al mismo tiempo, la institución requiere una solución viable sin costo de modelos de pago, por lo que la funcionalidad mantiene un modo local gratuito como respaldo.

## Alcance y aislamiento por rol

- **Secretario Académico:** consulta únicamente los procedimientos de Secretaría Académica y los artículos comunes de perfil y contraseña.
- **Docente:** consulta únicamente los procedimientos de Docencia y los artículos comunes de perfil y contraseña.
- **Administrador del Sistema:** no ve el enlace en el menú y recibe una denegación al abrir la URL o invocar una acción de Livewire.
- **Invitado:** es redirigido al inicio de sesión.
- Los artículos de ayuda se guardan como archivos Markdown en `resources/ayuda/` con metadatos de título, roles permitidos (`secretario`, `docente`) y preguntas sugeridas.
- El historial de la conversación es efímero: vive solo en el componente de la página y no se guarda en base de datos. Al recargar la página se pierde.

## Comportamiento

1. La página **Asistente de ayuda** aparece en el grupo de navegación **Ayuda** para los roles permitidos.
2. Muestra preguntas sugeridas según el rol, un campo de consulta con límite de caracteres, el aviso de no ingresar datos personales de estudiantes, la conversación actual, las fuentes de cada respuesta y el botón **Limpiar conversación**.
3. Al enviar una pregunta:
   - Se verifica el rol en el servidor.
   - Se valida que no esté vacía, que no supere el máximo configurado y que el usuario no haya superado el límite de consultas por hora.
   - Se recuperan del contenido permitido para el rol los fragmentos más relevantes mediante TF-IDF y similitud coseno con normalización de español (acentos, mayúsculas, palabras vacías y equivalencias básicas).
   - Si no hay coincidencias suficientes, se devuelve un mensaje fijo de que no se encontró información para el rol y no se invoca al modelo.
   - Si hay coincidencias y el proveedor gratuito está habilitado y configurado, se pide al modelo una respuesta usando únicamente los fragmentos recuperados, sin herramientas ni acceso a la base de datos.
   - Si el proveedor falla, no hay clave o se agotó la cuota, se devuelve una respuesta local con los procedimientos recuperados y sus fuentes, sin interrumpir el sistema.
4. Las fuentes mostradas provienen de los fragmentos recuperados, no de texto generado por el modelo.
5. Los estados controlados de la interfaz son: respuesta con IA, respuesta local de respaldo, sin coincidencias, pregunta inválida, límite alcanzado y conversación limpia.

## Reglas de negocio

1. **Solo ayuda y solo dos roles** — El contenido indexado solo admite los roles `secretario` y `docente`; cualquier otro rol en los metadatos se rechaza. El servicio rechaza a cualquier usuario que no sea Secretario Académico o Docente, incluso si se invoca fuera de la página.
2. **Sin historial persistente** — No se crean tablas ni registros de conversaciones. El límite de consultas usa la caché del sistema, no guarda el texto de las preguntas y se reinicia automáticamente.
3. **Sin datos académicos** — El asistente no consulta modelos académicos ni ejecuta acciones del sistema; su única entrada de conocimiento son los artículos de `resources/ayuda/`.
4. **IA opcional y gratuita** — El proveedor por defecto es Gemini mediante `laravel/ai` y su nivel gratuito. La clave se configura por variable de entorno; si falta o el servicio falla, se usa el modo local.
5. **Privacidad** — La interfaz advierte que no se escriban datos personales de estudiantes. Los registros de error no incluyen el texto de la pregunta ni la respuesta completa.
6. **Seguridad de salida** — La respuesta se escapa o se renderiza como Markdown seguro sin HTML crudo; el contenido del usuario no se interpreta como HTML.

## Criterios de aceptación

- [x] El Secretario Académico y el Docente acceden a **Asistente de ayuda**; el Administrador del Sistema recibe 403 y no ve el enlace.
- [x] Un usuario no autorizado no puede invocar la acción de consulta por Livewire.
- [x] El contenido de ayuda solo carga artículos con roles `secretario` y/o `docente`; la validación rechaza cualquier otro rol.
- [x] La recuperación filtra por rol: Docente no recibe fragmentos exclusivos de Secretaría y Secretaría no recibe fragmentos exclusivos de Docencia; ambos reciben artículos comunes.
- [x] Una pregunta sin coincidencias devuelve el mensaje de no disponibilidad y no invoca al agente de IA.
- [x] Con el SDK simulado, una consulta válida envía al agente el rol, la pregunta y solo los fragmentos permitidos, y devuelve la respuesta con las fuentes de los artículos recuperados.
- [x] Si el agente falla o no hay clave habilitada, la consulta devuelve los procedimientos recuperados en modo local sin interrumpir la página.
- [x] Se respetan el máximo de caracteres de la pregunta y el límite de consultas por hora configurable.
- [x] El botón **Limpiar conversación** borra el historial efímero de la sesión actual.
- [x] La página muestra el aviso de no ingresar datos personales, las preguntas sugeridas por rol y las fuentes de cada respuesta.
- [x] La salida no permite inyectar HTML crudo mediante la respuesta del modelo ni mediante la pregunta del usuario.
- [x] La suite de pruebas pasa, Pint no reporta cambios pendientes y `npm run build` compila correctamente.

## Fuera de alcance

- Consulta de calificaciones, estudiantes, secciones u otros datos académicos.
- Procedimientos del Administrador del Sistema, incluida la aprobación de reaperturas y la gestión de usuarios.
- Historial persistente entre sesiones, memoria entre usuarios o entrenamiento de modelos.
- Búsqueda semántica con embeddings de pago o pgvector.
