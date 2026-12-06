# ADR-002: Servidor MCP de solo lectura para el Agente Estratega

- **Estado:** Aceptado
- **Fecha:** 2026-12-05

## Contexto
El Agente Estratega (orquestado en n8n con Gemini) necesita consultar el expediente, los cargos, las evidencias y los vacíos de la matriz para proponer el plan R01. Permitir que el modelo ejecute SQL libre o escrituras directas conlleva el riesgo de alterar evidencias verificadas o inyectar datos no validados.

## Decisión
Implementar el servidor `preverix-mcp` en Python estrictamente en **modo solo lectura**, exponiendo herramientas acotadas (`consultar_expediente`, `consultar_directorio`, `consultar_evidencias`, `consultar_vacios`) respaldadas por consultas `SELECT` parametrizadas y un usuario/permiso sin privilegios `INSERT`, `UPDATE` ni `DELETE`.

## Alternativas descartadas
- **MCP con acceso de lectura y escritura:** Descartado para impedir que una alucinación o prompt injection modifique el historial de evidencias o marque afirmaciones como confirmadas.
- **Pasar toda la base de datos en el prompt sin MCP:** Descartado por consumo innecesario de tokens y falta de modularidad entre n8n y MySQL.

## Consecuencias
- **Positivas:** Protege la integridad de los invariantes INV-1 a INV-8 frente a acciones autónomas del agente y audita exactamente qué contexto lee la IA.
- **Negativas:** Todo nuevo paso o acción propuesta por el Agente Estratega debe ser revisado y registrado explícitamente por el usuario desde la aplicación PHP.