-- Administración separada de los jugadores: tabla propia de administradores, enlaces y sesiones.
-- Se ejecuta una vez (phpMyAdmin) con un usuario con permisos de estructura.

CREATE TABLE IF NOT EXISTS administradores (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email          VARCHAR(190) NOT NULL,
  nombre         VARCHAR(120) NOT NULL DEFAULT '',
  activo         TINYINT(1)   NOT NULL DEFAULT 1,
  ultimo_acceso  DATETIME     NULL,
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO administradores (email, nombre) VALUES
  ('presidencia@fpadelceuta.com', 'Presidencia'),
  ('soporte@dondigital.es', 'Soporte DonDigital');

CREATE TABLE IF NOT EXISTS admin_enlaces (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  expira_en   DATETIME NOT NULL,
  usado_en    DATETIME NULL,
  ip          VARCHAR(45) NOT NULL,
  creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_admin_enlaces_token (token_hash),
  KEY ix_admin_enlaces_admin (admin_id, creado_en),
  CONSTRAINT fk_admin_enlaces_admin FOREIGN KEY (admin_id) REFERENCES administradores (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_sesiones (
  id_hash    CHAR(64) PRIMARY KEY,
  admin_id   INT UNSIGNED NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  visto_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expira_en  DATETIME NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  agente     VARCHAR(255) NOT NULL DEFAULT '',
  KEY ix_admin_sesiones_expira (expira_en),
  CONSTRAINT fk_admin_sesiones_admin FOREIGN KEY (admin_id) REFERENCES administradores (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Las tablas de jugadores dejan de mezclar administración.
DELETE FROM accesos_enlace WHERE destino = 'admin';
ALTER TABLE accesos_enlace DROP COLUMN destino;
DELETE FROM sesiones WHERE es_admin = 1;
ALTER TABLE sesiones DROP COLUMN es_admin;
