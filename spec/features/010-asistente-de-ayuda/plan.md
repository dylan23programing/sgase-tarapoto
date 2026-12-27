# 010 · Plan de implementación

## Enfoque

Asistente de ayuda RAG con recuperación local gratuita y generación opcional mediante el nivel gratuito de Gemini usando el SDK oficial `laravel/ai`. Si la IA no está configurada o falla, la página responde igualmente con los procedimientos recuperados.

## Componentes

### Contenido

- `resources/ayuda/*.md`: artículos curados para Secretario Académico, Docente y artículos comunes.
- Metadatos simples en front matter:
  - `titulo`: título visible del artículo.
  - `roles`: lista separada por comas; solo `secretario` y `docente`.
  - `preguntas`: preguntas sugeridas separadas por `|`.
- Cada artículo se divide por encabezados `##` en fragmentos con artículo, título, encabezado, roles, orden y contenido.

### Servicios

- `App\Services\Ayuda\NormalizadorAyuda`: normaliza a minúsculas, quita acentos, tokeniza, elimina palabras vacías y aplica equivalencias/stemming básico en español.
- `App\Services\Ayuda\ContenidoAyudaService`: lee y valida los artículos, filtra por rol y devuelve fragmentos y preguntas sugeridas.
- `App\Services\Ayuda\RecuperadorAyudaService`: construye un índice TF-IDF sobre los fragmentos permitidos y devuelve los más similares al vector de la pregunta, por encima de la similitud mínima.
- `App\Services\Ayuda\AsistenteAyudaService`: orquesta rol, validación, límite de consultas, recuperación, generación con IA, respaldo local y armado de fuentes.

### Agente de IA

- `App\Ai\Agents\AsistenteAyuda`: agente sin herramientas ni memoria que recibe rol, pregunta y contexto recuperado.
- Proveedor y modelo configurables por `.env`; por defecto Gemini y el modelo más económico del proveedor. La clave no se guarda en el repositorio.
- Se usa el atributo de modelo económico y un límite de tokens. Las instrucciones obligan a responder solo con el contexto, no dar procedimientos de otros roles ni información general.
- Los errores del proveedor se registran sin el texto de la pregunta y se activa el respaldo local.

### Presentación

- `App\Filament\Pages\AsistenteAyuda`: página Filament con `canAccess()` para Secretario Académico y Docente, estado de conversación en propiedad pública de Livewire y acciones `enviar`, `preguntarSugerida` y `limpiar`.
- Vista `resources/views/filament/pages/asistente-ayuda.blade.php`: preguntas sugeridas, aviso de privacidad, historial, fuentes, indicador de modo IA/local y campo de consulta.
- Renderizado de respuestas como Markdown seguro sin HTML crudo.

### Configuración

- `config/ayuda.php`: ruta de artículos, límites de recuperación, máximo de caracteres, límite de consultas por hora, proveedor/modelo/tiempo de espera de IA.
- `config/ai.php`: configuración publicada del SDK con Gemini como proveedor por defecto.
- `.env.example`: variables `GEMINI_API_KEY`, `AYUDA_IA_HABILITADA`, `AYUDA_IA_PROVEEDOR`, `AYUDA_IA_MODELO` vacías o con valores seguros.

## Decisiones

- **Sin tabla ni índice persistente:** el corpus es pequeño y se parsea en memoria; no hay migraciones ni dependencia de pgvector.
- **TF-IDF + coseno en PHP:** funciona en local, pruebas y Laravel Cloud sin servicios externos ni costo.
- **IA opcional con respaldo:** si `AYUDA_IA_HABILITADA` es falso, no hay clave o el proveedor falla, la respuesta se arma con los fragmentos recuperados.
- **Aislamiento estricto:** el rol se determina en el servidor y el repositorio de contenido solo entrega fragmentos permitidos para ese rol.
- **Historial efímero:** la conversación vive en memoria de Livewire y no se guarda en base de datos.
- **Pruebas sin red:** el agente se simula con el fake del SDK y se verifica que las preguntas sin coincidencias no lo invoquen.

## Archivos previstos

- `app/Ai/Agents/AsistenteAyuda.php`
- `app/Filament/Pages/AsistenteAyuda.php`
- `app/Services/Ayuda/NormalizadorAyuda.php`
- `app/Services/Ayuda/ContenidoAyudaService.php`
- `app/Services/Ayuda/RecuperadorAyudaService.php`
- `app/Services/Ayuda/AsistenteAyudaService.php`
- `config/ai.php`, `config/ayuda.php`
- `resources/ayuda/*.md`
- `resources/views/filament/pages/asistente-ayuda.blade.php`
- `tests/Feature/Ayuda/...`

## Validación

- Pruebas de acceso, aislamiento de roles, validación del contenido, recuperación, respaldo local, agente simulado, límites, limpieza y escape de salida.
- `php artisan test --compact`
- `vendor/bin/pint --dirty --format agent`
- `npm run build`
