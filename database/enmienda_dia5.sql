USE preverix_db;

-- Tabla para informes generados automáticamente por el flujo de n8n (Día 5)
CREATE TABLE IF NOT EXISTS informes_auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediente_id INT NOT NULL DEFAULT 1,
    resumen TEXT NOT NULL,
    total_vacios INT NOT NULL DEFAULT 0,
    origen VARCHAR(50) NOT NULL DEFAULT 'n8n',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_inf_exp FOREIGN KEY (expediente_id) REFERENCES expedientes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Tabla para planes R01 aceptados por el usuario (con citas y advertencia)
CREATE TABLE IF NOT EXISTS planes_r01 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediente_id INT NOT NULL DEFAULT 1,
    plan_json LONGTEXT NOT NULL,
    advertencia VARCHAR(255) NOT NULL,
    aceptado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_plan_exp FOREIGN KEY (expediente_id) REFERENCES expedientes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;