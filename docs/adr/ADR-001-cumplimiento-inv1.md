# ADR-001: Cumplimiento de INV-1 (Obligatoriedad de fuente en afirmaciones)

- **Estado:** Aceptado
- **Fecha:** 2026-12-05

## Contexto
El invariante INV-1 establece que ninguna afirmación puede guardarse sin una fuente asociada. Validar esta regla únicamente en la interfaz PHP dejaría la base de datos vulnerable ante inserciones directas, scripts o fallos de validación en el cliente.

## Decisión
Hacer cumplir INV-1 en **ambas capas (base de datos y aplicación)**:
1. En MySQL: definir `fuente_id INT NOT NULL` con `FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT`.
2. En PHP (pantalla P4 y extractor): verificar que `fuente_id` sea un entero positivo existente en `fuentes` antes de ejecutar la sentencia preparada `INSERT`.

## Alternativas descartadas
- **Validar solo en el formulario PHP:** Descartado porque un `INSERT` directo en phpMyAdmin o una falla en el controlador permitiría registros huérfanos sin respaldo documental.
- **Validar solo en MySQL:** Descartado porque devolvería excepciones SQL crudas sin retroalimentación clara para el usuario comercial en la interfaz.

## Consecuencias
- **Positivas:** Garantía absoluta de trazabilidad documental en cualquier vía de ingreso de datos y mensajes claros en la interfaz.
- **Negativas:** Obliga a registrar previamente la fuente en la tabla `fuentes` antes de crear cualquier afirmación asociada.   