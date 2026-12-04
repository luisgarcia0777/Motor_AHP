CREATE DATABASE IF NOT EXISTS motor_ahp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE motor_ahp;

CREATE TABLE IF NOT EXISTS configuracion_ahp (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    comparaciones_json LONGTEXT NOT NULL,
    pesos_json LONGTEXT NOT NULL,
    fuente_juicios VARCHAR(500) NOT NULL,
    numero_evaluadores INT UNSIGNED NOT NULL DEFAULT 0,
    ci DECIMAL(14,10) NOT NULL DEFAULT 0,
    cr DECIMAL(14,10) NOT NULL DEFAULT 0,
    estado VARCHAR(40) NOT NULL DEFAULT 'demostracion_pendiente',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activo (activo, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evaluaciones (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    empresa VARCHAR(180) NOT NULL,
    proyecto VARCHAR(255) NOT NULL,
    tipo_dato VARCHAR(40) NOT NULL DEFAULT 'evaluacion',
    estado VARCHAR(80) NOT NULL,
    estado_revision VARCHAR(40) NOT NULL DEFAULT 'pendiente_revision',
    entrada_json LONGTEXT NOT NULL,
    resultado_json LONGTEXT NOT NULL,
    revision_json LONGTEXT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revisado_en TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_empresa (empresa),
    INDEX idx_creado_en (creado_en),
    INDEX idx_revision (estado_revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    evaluacion_id BIGINT UNSIGNED NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    nombre_guardado VARCHAR(255) NOT NULL,
    ruta_relativa VARCHAR(500) NOT NULL,
    mime_type VARCHAR(160) NOT NULL,
    tamano_bytes BIGINT UNSIGNED NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_documentos_evaluacion FOREIGN KEY (evaluacion_id) REFERENCES evaluaciones(id) ON DELETE CASCADE,
    INDEX idx_evaluacion (evaluacion_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Configuración inicial exclusivamente demostrativa. Sustituir por juicios
-- obtenidos de especialistas y validados (CR < 0,10) desde el panel interno.
INSERT INTO configuracion_ahp
    (comparaciones_json, pesos_json, fuente_juicios, numero_evaluadores, ci, cr, estado, activo)
SELECT
    '{"C1_C2":1,"C1_C3":1,"C1_C4":1,"C2_C3":1,"C2_C4":1,"C3_C4":1}',
    '{"C1":0.25,"C2":0.25,"C3":0.25,"C4":0.25}',
    'Matriz de demostración: juicios de expertos pendientes',
    0, 0, 0, 'demostracion_pendiente', 1
WHERE NOT EXISTS (SELECT 1 FROM configuracion_ahp);
