-- EJECUTAR SOLO si ya tenía una versión anterior de motor_ahp instalada.
-- Haga una copia de seguridad antes de ejecutar.
USE motor_ahp;
ALTER TABLE evaluaciones
    ADD COLUMN estado_revision VARCHAR(40) NOT NULL DEFAULT 'pendiente_revision' AFTER estado,
    ADD COLUMN revision_json LONGTEXT NULL AFTER resultado_json,
    ADD COLUMN revisado_en TIMESTAMP NULL DEFAULT NULL AFTER creado_en;
CREATE INDEX idx_revision ON evaluaciones (estado_revision);
