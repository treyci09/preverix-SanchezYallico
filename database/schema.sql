CREATE DATABASE IF NOT EXISTS preverix_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE preverix_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS afirmaciones;
DROP TABLE IF EXISTS vinculos;
DROP TABLE IF EXISTS acciones;
DROP TABLE IF EXISTS celdas_matriz;
DROP TABLE IF EXISTS expedientes;
DROP TABLE IF EXISTS fuentes;
DROP TABLE IF EXISTS personas;
DROP TABLE IF EXISTS cargos;
DROP TABLE IF EXISTS organizaciones;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. ORGANIZACIONES
CREATE TABLE organizaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    razon_social VARCHAR(200) NOT NULL,
    nombre_comercial VARCHAR(150) NOT NULL,
    alias_es VARCHAR(150) NULL,
    alias_en VARCHAR(150) NULL,
    dominio_oficial VARCHAR(150) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. EXPEDIENTES
CREATE TABLE expedientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizacion_id INT NOT NULL,
    pais VARCHAR(80) NOT NULL,
    oferta VARCHAR(255) NOT NULL,
    objetivo TEXT NOT NULL,
    ruta VARCHAR(20) NOT NULL DEFAULT 'R01',
    decision_profundidad VARCHAR(80) NOT NULL DEFAULT 'Profundidad estándar',
    decision_modo VARCHAR(80) NOT NULL DEFAULT 'Modo desde cero',
    decision_reporte VARCHAR(80) NOT NULL DEFAULT 'Reporte HTML imprimible',
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_exp_org FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 3. CARGOS (INV-2: titulo_original separado de idioma y traduccion; INV-3: separado de personas)
CREATE TABLE cargos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizacion_id INT NOT NULL,
    codigo_registro VARCHAR(30) NOT NULL UNIQUE,
    familia_funcional ENUM('Compras de bienes', 'Materiales y almacenes', 'Mantenimiento e ingeniería') NOT NULL,
    nivel ENUM('Dirección', 'Jefatura', 'Operación y compras') NOT NULL,
    titulo_original VARCHAR(150) NOT NULL,
    idioma_titulo VARCHAR(10) NOT NULL DEFAULT 'es',
    titulo_traduccion VARCHAR(150) NULL,
    CONSTRAINT fk_cargo_org FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. PERSONAS (INV-3: sin columna cargo; INV-8: prefijo DEMO- obligatorio y sin correo ni telefono)
CREATE TABLE personas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_demo VARCHAR(30) NOT NULL UNIQUE,
    nombre_ficticio VARCHAR(150) NOT NULL,
    es_simulado TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_persona_demo CHECK (codigo_demo LIKE 'DEMO-%')
) ENGINE=InnoDB;

-- 5. VINCULOS (INV-3: cargo_id NULL permitido para personas sin cargo conocido)
CREATE TABLE vinculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizacion_id INT NOT NULL,
    persona_id INT NOT NULL,
    cargo_id INT NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    CONSTRAINT fk_vinc_org FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id) ON DELETE RESTRICT,
    CONSTRAINT fk_vinc_persona FOREIGN KEY (persona_id) REFERENCES personas(id) ON DELETE RESTRICT,
    CONSTRAINT fk_vinc_cargo FOREIGN KEY (cargo_id) REFERENCES cargos(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. FUENTES (INV-4: fecha_consulta NOT NULL y fecha_dato NULL permitido)
CREATE TABLE fuentes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_registro VARCHAR(30) NOT NULL UNIQUE,
    tipo_fuente VARCHAR(80) NOT NULL,
    url_o_documento TEXT NOT NULL,
    autor VARCHAR(150) NOT NULL,
    seccion VARCHAR(150) NULL,
    fecha_dato DATE NULL,
    fecha_consulta DATE NOT NULL,
    es_simulado TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 7. AFIRMACIONES (INV-1: fuente_id NOT NULL + FK; INV-5: 7 estados y 3 vigencias; INV-6: versionado sin sobrescritura)
CREATE TABLE afirmaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fuente_id INT NOT NULL,
    sujeto_tipo ENUM('organizacion', 'cargo', 'persona', 'vinculo') NOT NULL,
    sujeto_id INT NOT NULL,
    atributo VARCHAR(100) NOT NULL,
    valor TEXT NOT NULL,
    estado_evidencia ENUM(
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario'
    ) NOT NULL,
    vigencia ENUM(
        'vigente con evidencia',
        'vigencia pendiente',
        'histórico'
    ) NOT NULL,
    version INT NOT NULL DEFAULT 1,
    es_historico TINYINT(1) NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_afirm_fuente FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 8. CELDAS_MATRIZ (3 familias x 3 niveles = 9 celdas)
CREATE TABLE celdas_matriz (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediente_id INT NOT NULL,
    familia_funcional ENUM('Compras de bienes', 'Materiales y almacenes', 'Mantenimiento e ingeniería') NOT NULL,
    nivel ENUM('Dirección', 'Jefatura', 'Operación y compras') NOT NULL,
    aplicabilidad ENUM('Aplica directo', 'Aplica indirecto', 'No aplica') NOT NULL DEFAULT 'Aplica directo',
    prioridad ENUM('P1', 'P2', 'P3') NOT NULL DEFAULT 'P1',
    estado_investigacion ENUM('Sin evidencia', 'En revisión', 'Con evidencia parcial', 'Con evidencia vigente') NOT NULL DEFAULT 'Sin evidencia',
    consulta_es TEXT NOT NULL,
    consulta_en TEXT NOT NULL,
    CONSTRAINT fk_celda_exp FOREIGN KEY (expediente_id) REFERENCES expedientes(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_celda_exp (expediente_id, familia_funcional, nivel)
) ENGINE=InnoDB;

-- 9. ACCIONES (Plan operativo R01)
CREATE TABLE acciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediente_id INT NOT NULL,
    hito VARCHAR(200) NOT NULL,
    responsable VARCHAR(150) NOT NULL,
    fecha_objetivo DATE NULL,
    canal VARCHAR(200) NOT NULL,
    estado ENUM('pendiente', 'en gestion', 'completado', 'bloqueado', 'no requerido') NOT NULL DEFAULT 'pendiente',
    CONSTRAINT fk_accion_exp FOREIGN KEY (expediente_id) REFERENCES expedientes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;