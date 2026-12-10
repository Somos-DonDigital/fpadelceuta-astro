-- Jugadores sin DNI válido (importados de la web antigua para revisar) e historial de
-- inscripciones de la web antigua (WordPress/Elementor), un registro por jugador y envío.
ALTER TABLE jugadores
  MODIFY dni VARCHAR(16) NULL,
  ADD COLUMN revisar TINYINT(1) NOT NULL DEFAULT 0 AFTER activo,
  ADD COLUMN nota_revision VARCHAR(200) NOT NULL DEFAULT '' AFTER revisar,
  ADD KEY ix_jugadores_revisar (revisar);

CREATE TABLE IF NOT EXISTS historial_inscripciones (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jugador_id    INT UNSIGNED NOT NULL,
  envio_origen  INT UNSIGNED NOT NULL COMMENT 'id del envío de Elementor en la web antigua',
  torneo        VARCHAR(200) NOT NULL,
  categoria     VARCHAR(120) NOT NULL DEFAULT '',
  pareja        VARCHAR(200) NOT NULL DEFAULT '',
  fecha         DATETIME NULL COMMENT 'UTC',
  UNIQUE KEY uk_hist_jugador_envio (jugador_id, envio_origen),
  KEY ix_hist_fecha (fecha),
  CONSTRAINT fk_hist_jugador FOREIGN KEY (jugador_id) REFERENCES jugadores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
