# Servidor MCP de Solo Lectura — PREVERIX

Servidor construido con `FastMCP` (`mcp/servidor.py`) que expone consultas de solo lectura sobre `preverix_db` usando el usuario restringido `preverix_mcp` (permiso `SELECT` únicamente).

## Herramientas expuestas
- `buscar_cargos(familia, nivel, solo_sin_titular)`: lista cargos filtrados por familia funcional, nivel y disponibilidad de titular.
- `ver_afirmaciones(codigo)`: devuelve las afirmaciones vigentes de un cargo o persona junto con su fuente y estado de evidencia.
- `ver_vacios(expediente_id)`: evalúa las 9 celdas de la matriz de investigación sin IA.
- `ver_expediente(expediente_id)`: devuelve la ficha del expediente y acciones R01.
