# Lista de Tareas de Implementación — PREVERIX PMV

> **Nota de fase:** Este documento constituye la planificación derivada de `design.md` para su ejecución a partir del Día 3.

## Fase 1 · Base de Datos e Invariantes (Día 3)
- [ ] **T-01:** Crear `database/schema.sql` con las 9 entidades (`organizaciones`, `expedientes`, `cargos`, `personas`, `vinculos`, `fuentes`, `afirmaciones`, `celdas_matriz`, `acciones`) haciendo cumplir en MySQL los invariantes INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8.
- [ ] **T-02:** Crear `database/seed.sql` con 1 organización real (Minera Las Bambas), 6 fuentes (3 oficiales reales y 3 `DEMO-`), 10 cargos (incluyendo 2 en inglés con traducción y 2 sin titular), 8 personas `DEMO-` (2 sin cargo), 8 vínculos, 25 afirmaciones cubriendo los 7 estados y 3 vigencias (1 con 2 versiones), 9 celdas de matriz y 6 acciones R01.
- [ ] **T-03:** Importar `schema.sql` y `seed.sql` en MySQL sobre XAMPP y verificar los conteos mínimos y restricciones de integridad.

## Fase 2 · Aplicación Web Núcleo en PHP/PDO (Día 3)
- [ ] **T-04:** Configurar conexión segura mediante `app/config.example.php` y `app/config.php` (ignorado en Git) usando PDO y sentencias preparadas.
- [ ] **T-05:** Implementar **P1 (Ficha de expediente)** para crear y editar el expediente del caso con validación de campos obligatorios.
- [ ] **T-06:** Implementar **P2 (Directorio)** con filtros por familia, nivel, estado de evidencia y vigencia, etiquetas `Simulado` y distinción visual para `Sugerido por PREVERIX`.
- [ ] **T-07:** Implementar **P3 (Detalle con evidencia)** mostrando fuente, enlace, fechas separadas, título original/traducción e historial de versiones.
- [ ] **T-08:** Implementar **P4 (Registrar o corregir afirmación)** bloqueando registros sin fuente y aplicando versionado sin sobrescritura (INV-6).

## Fase 3 · Motor de IA y Servidor MCP (Día 4)
- [ ] **T-09:** Implementar integración con API de Gemini (`gemini-2.5-flash`) para extracción estructurada en JSON con defensa contra inyección de instrucciones (INV-7).
- [ ] **T-10:** Implementar servidor MCP en Python (`preverix-mcp`) con herramientas de solo lectura sobre MySQL.

## Fase 4 · Orquestación n8n, Auditoría y Reporte (Día 5)
- [ ] **T-11:** Implementar lógica del Auditor de vacíos sobre las 9 celdas de la matriz sin declarar exhaustividad.
- [ ] **T-12:** Configurar flujo en n8n con agente estratega R01 conectado al servidor MCP de solo lectura y generar vista de reporte HTML imprimible.

## Fase 5 · Pruebas de Calidad y Gobernanza (Día 6)
- [ ] **T-13:** Ejecutar batería completa de pruebas de invariantes (V1 a V5), pruebas de inyección (INV-7) y redactar acta de aceptación.