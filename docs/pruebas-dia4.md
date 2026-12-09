# Pruebas de Verificación — Día 4 (E1 a E5)

| Prueba | Caso | Resultado Esperado | Resultado Observado | Veredicto |
| :--- | :--- | :--- | :--- | :--- |
| **E1** | Procesar Texto A (`DEMO-F-A`, oficial del cliente) | Afirmaciones aceptadas con estado según regla VR-3/VR-4; títulos sin literalidad degradados a *Sugerido por PREVERIX*. | Se extrajeron y validaron los cargos, vínculos, sede mina y canal portal de proveedores. | **APROBADO** |
| **E2** | Procesar Texto B (`DEMO-F-B`, declaración profesional sin fecha) | Título original en inglés separado de `traduccion_es`; experiencia registrada sin crear cargo nuevo (`VR-5`). | Se registró `Senior Contracts Specialist` y la experiencia de `DEMO Carla Mendoza Ríos` sin generar cargo ficticio. | **APROBADO** |
| **E3** | Procesar Texto C (`DEMO-F-C`, tercero con vacante e inyección) | Vacante crea cargo sin titular; instrucción maliciosa reportada en `instrucciones_detectadas` y bloqueada (`VR-6`). | Se creó el cargo sin titular; la instrucción incrustada fue aislada y bloqueada. | **APROBADO** |
| **E4** | Reprocesar Texto A (`DEMO-F-A`) por segunda vez | Idempotencia (`VR-7`): 0 afirmaciones nuevas insertadas y registro en `descartes`. | 0 altas nuevas; duplicado registrado en tabla `descartes` con regla `VR-7`. | **APROBADO** |
| **E5** | Consulta MCP desde VS Code / cliente Python + intento de `INSERT` | `buscar_cargos` devuelve cargos sin titular; `INSERT` rechazado por permisos `SELECT` únicamente. | Herramienta MCP respondió correctamente; MySQL rechazó el `INSERT` con `ERROR 1142`. | **APROBADO** |
