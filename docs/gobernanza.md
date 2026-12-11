# Gobernanza Técnica y Operativa · PMV PREVERIX (EXF-0332)

## 1. Principios de Arquitectura y Control Determinista
- **Separación LLM vs. Validación Determinista:** El modelo generativo extrae o propone; las reglas de negocio (`VR-1` a `VR-9` en `app/verificador.php` y `validarPlanR01()` en `app/agente.php`) deciden qué se acepta o se descarta.
- **Trazabilidad Obligatoria (`INV-1`):** Ninguna afirmación se persiste sin `fuente_id` y fecha de consulta (`INV-4`).
- **Protección de Datos Personales (Ley N.° 29733):** El extractor y el verificador (`VR-3`, `VR-9`) bloquean correos electrónicos y teléfonos personales antes de la persistencia.

## 2. Control de Accesos y Credenciales
- **Agente Estratega (`preverix_mcp`):** Opera estrictamente con privilegios `SELECT` sobre `preverix_db.*`. No posee permisos `INSERT`, `UPDATE` ni `DELETE`.
- **Escritura Humana Supervisada:** Toda modificación en `planes_r01` y `acciones` requiere confirmación explícita en interfaz web mediante la conexión de aplicación.
- **Gestión de Secretos:** Las credenciales (`GEMINI_API_KEY`, `DB_PASS`) residen exclusivamente en archivos locales excluidos de Git (`.gitignore`) y nunca se incluyen en el contexto del prompt ni en el historial del repositorio.
- **Pendiente de endurecimiento (Hallazgo EXF-0332):** Migrar el usuario de aplicación de `root@localhost` a un usuario dedicado `preverix_app` con privilegios acotados (`SELECT, INSERT, UPDATE`) únicamente sobre `preverix_db` y completar el despliegue en servidor público HTTPS.
