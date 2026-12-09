USE preverix_db;

-- Enmienda Día 4 (VR-8): Registro de afirmaciones rechazadas por el verificador
CREATE TABLE IF NOT EXISTS descartes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fuente_id INT NOT NULL,
    regla_codigo VARCHAR(10) NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    sujeto_tipo VARCHAR(50) NULL,
    sujeto VARCHAR(200) NULL,
    atributo VARCHAR(50) NULL,
    valor TEXT NULL,
    texto_literal TEXT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_desc_fuente FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Usuario de solo lectura para el servidor MCP (Sección 5 - Día 4)
DROP USER IF EXISTS 'preverix_mcp'@'localhost';
CREATE USER 'preverix_mcp'@'localhost' IDENTIFIED BY 'PreverixMcp2026!';
GRANT SELECT ON preverix_db.* TO 'preverix_mcp'@'localhost';
FLUSH PRIVILEGES;