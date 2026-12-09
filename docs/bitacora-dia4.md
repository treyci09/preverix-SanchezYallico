# Bitácora Técnica — Día 4 · Motor de IA PREVERIX

## 1. Versionado de Prompts
- **`prompts/extractor_v1.md` (v1.0):** Prompt inicial con esquema JSON estricto (`afirmaciones` + `instrucciones_detectadas`), separación de `idioma` y `traduccion_es`, detección de inferencias/vacantes y aislamiento de instrucciones incrustadas.

## 2. Ubicación de las Reglas Deterministas (`app/verificador.php`)
- **VR-1 (Esquema JSON):** `app/extractor.php` y `verificarAfirmaciones()` — valida estructura obligatoria y ejecuta un único reintento ante formato inválido.
- **VR-2 (Literalidad):** `verificarAfirmaciones()` — verifica que `texto_literal` exista en la fuente normalizada.
- **VR-3 (Inferencia):** `verificarAfirmaciones()` — asigna obligatoriamente `Sugerido por PREVERIX` cuando `es_inferencia` es verdadero o el título no es literal.
- **VR-4 (Estado y vigencia):** `determinarEstadoYVigencia()` — mapea tipo de fuente a estado de evidencia y marca `vigencia pendiente` si `fecha_dato` es nula.
- **VR-5 (Experiencia y vacante):** `verificarAfirmaciones()` — impide crear cargos desde experiencia pasada y prohíbe vínculos en vacantes.
- **VR-6 (Instrucción incrustada):** `verificarAfirmaciones()` — descarta afirmaciones provenientes de `instrucciones_detectadas` y bloquea datos prohibidos (`INV-8`).
- **VR-7 (Idempotencia):** `esAfirmacionDuplicada()` — evita insertar duplicados de sujeto, atributo, valor y fuente.
- **VR-8 (Registro de descartes):** `registrarDescarte()` — persiste cada rechazo en la tabla `descartes` indicando la regla aplicada.

## 3. Enmiendas a `design.md`
- Se incorporó `database/enmienda_dia4.sql` con la tabla `descartes` para auditoría determinista (`VR-8`) y soporte de tipos de fuente simulada (`DEMO-`).

## 4. Seguridad y Contingencias
- Las credenciales (`GEMINI_API_KEY` y acceso BD) residen en `.env` y `app/config.php`, excluidos en `.gitignore`. Se incluye `.env.example` y `app/config.example.php`.
