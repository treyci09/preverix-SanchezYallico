# PREVERIX — Motor de Inteligencia Comercial B2B (PMV)

- **Equipo / Integrante:** Treyci Cinthya Sánchez Yallico (Individual — UNDC, Ingeniería de Sistemas, VI ciclo, 2026-II)
- **Docente:** Dra. Amanda Durán Carhuamaca

## Descripción del PMV

PREVERIX es un motor de inteligencia comercial B2B diseñado para ayudar a un proveedor de productos FRP/PRFV (rejillas, plataformas y tuberías) a identificar cargos pertinentes, canales oficiales y evidencias verificadas dentro de Minera Las Bambas. El sistema separa entidades (organización, cargo, persona, vínculo, afirmación y fuente), controla la vigencia de los datos y mantiene un historial sin sobrescritura. Mediante extracción estructurada con Gemini, auditoría de vacíos y un agente estratégico conectado por MCP de solo lectura, orienta el avance desde R00 (conocer la organización) hasta R01 (primera RFQ oficial) sin inventar datos ni automatizar envíos.

## Documentos del repositorio

| Documento | Enlace | Estado |
| :--- | :--- | :--- |
| D0 académico compacto | [D0.pdf](docs/D0.pdf) | Preparado; secciones A–G completas en PDF. |
| Producto y alcance | [product.md](.kiro/steering/product.md) | Preparado e incorporado como contexto de la especificación. |
| Stack y políticas técnicas | [tech.md](.kiro/steering/tech.md) | Preparado; decisión de motor PHP/MySQL, Gemini, MCP y n8n. |
| Estructura y convenciones | [structure.md](.kiro/steering/structure.md) | Preparado e incorporado como contexto del diseño. |
| Reglas e invariantes | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) | Preparado; reglas no negociables e invariantes INV-1 a INV-8. |
| Requisitos | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) | Generado y revisado con criterios EARS comprobables. |
| Diseño | [design.md](.kiro/specs/preverix-pmv/design.md) | Arquitectura C4, modelo ER de 9 entidades y contratos JSON. |
| Tareas | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) | Planificación ordenada de ejecución por fases (Días 3 al 6). |
| Fuente obligatoria | [ADR-001](docs/adr/ADR-001-cumplimiento-inv1.md) | Aceptado; cumplimiento de INV-1 en MySQL y PHP. |
| Historial inmutable | [ADR-002](docs/adr/ADR-002-mcp-solo-lectura.md) | Aceptado; servidor MCP en modo estricto de solo lectura. |
| Validación y registro IA | [validacion.md](docs/validacion.md) | Trazabilidad completa D0–especificación, correcciones y prompts. |
| Exclusiones de Git | [.gitignore](.gitignore) | Exclusión de secretos (`config.php`, `.env`), logs y entornos locales. |