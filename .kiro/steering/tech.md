# Stack Tecnológico Obligatorio — PREVERIX

Toda especificación, diseño y código generado para PREVERIX debe ajustarse estrictamente a las siguientes tecnologías gratuitas y locales del curso:

- **Aplicación web:** PHP 8+ y MySQL/MariaDB ejecutándose sobre XAMPP local; interfaz construida únicamente con HTML5, CSS3 y JavaScript puro (sin frameworks de backend ni frontend).
- **Acceso a datos en PHP:** PDO con sentencias preparadas obligatorias; credenciales aisladas en `app/config.php` (excluido en `.gitignore`, con plantilla `app/config.example.php`).
- **Inteligencia Artificial:** API de Gemini (`gemini-2.5-flash`) con salida estructurada en JSON (`response_mime_type = application/json`).
- **Acceso del agente a los datos:** Servidor MCP implementado en Python (`mcp`), configurado estrictamente en modo **solo lectura**.
- **Orquestación:** n8n local/autohospedado para coordinar el flujo del agente estratega.
- **Control de versiones y diagramas:** GitHub; todos los diagramas de arquitectura (C4) y entidad-relación (ER) se redactan en sintaxis **Mermaid** dentro de los archivos `.md`.

No se permite sustituir este stack por Node.js, Python web (Flask/FastAPI), React, Vue, PostgreSQL ni bases vectoriales.