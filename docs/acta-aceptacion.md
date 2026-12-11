# Acta de Aceptación y Auditoría Forense · PMV PREVERIX (EXF-0332)

- **Proyecto:** Sistema de Inteligencia Comercial y Gobernanza de Evidencia PREVERIX
- **Código de Examen:** EXF-0332
- **Fecha de Auditoría:** 10 de diciembre de 2026
- **Entorno Verificado:** PHP 8.2.12 · MariaDB (puerto 3307) · Servidor local `http://localhost:8088`

## Resultados de Auditoría Forense (Release EXF-0332)
1. **Pruebas Automatizadas (`php phpunit.phar tests`):** CUMPLE — `OK (1 test, 5 assertions)` verificando la regla `VR-9` (`tests/VerificadorVr9Test.php`) sin llamadas externas a APIs de IA.
2. **Higiene de Secretos en Git (`git log --all -p -S "AIza"`):** CUMPLE — Cero exposiciones de claves de API en el historial completo de commits.
3. **Privilegios de Base de Datos (`SHOW GRANTS`):**
   - `preverix_mcp@localhost`: CUMPLE — Restringido exclusivamente a `GRANT SELECT ON preverix_db.*`.
   - `root@localhost` (aplicación local): HALLAZGO — Usa `ALL PRIVILEGES` en entorno local; se documenta en `docs/gobernanza.md` la creación de usuario aplicativo dedicado (`preverix_app`) para entorno productivo.
4. **Disponibilidad Pública y Evidencia `DEMO-F-EXF-0332`:** EN PROCESO (Local-only) — La fuente `DEMO-F-EXF-0332` está registrada y auditada en la base local (`localhost:8088`), sin instancia pública desplegada al cierre de esta release.
5. **Seguridad del Agente Estratega (`docs/examen-final/agente.md`):** Reforzada en `prompts/estratega_v1.md` con regla explícita de confidencialidad de instrucciones internas y nombres de herramientas.
