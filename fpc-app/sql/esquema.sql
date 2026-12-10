-- Esquema de la plataforma de la Federación de Pádel de Ceuta (MySQL 8 / MariaDB 10.6+)
-- Importes en céntimos (enteros). Fechas en UTC.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS jugadores (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre          VARCHAR(80)  NOT NULL,
  apellidos       VARCHAR(120) NOT NULL DEFAULT '',
  dni             VARCHAR(16)  NULL COMMENT 'NULL solo en fichas importadas sin DNI válido (revisar = 1)',
  email           VARCHAR(190) NOT NULL,
  telefono        VARCHAR(25)  NOT NULL DEFAULT '',
  genero          ENUM('M','F','X') NULL,
  nacimiento      DATE NULL,
  licencia        VARCHAR(30)  NOT NULL DEFAULT '',
  federacion      ENUM('auto','federado','no_federado') NOT NULL DEFAULT 'auto',
  activo          TINYINT(1)   NOT NULL DEFAULT 1,
  revisar         TINYINT(1)   NOT NULL DEFAULT 0,
  nota_revision   VARCHAR(200) NOT NULL DEFAULT '',
  creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_jugadores_dni (dni),
  KEY ix_jugadores_email (email),
  KEY ix_jugadores_nombre (nombre, apellidos),
  KEY ix_jugadores_apellidos (apellidos),
  KEY ix_jugadores_telefono (telefono),
  KEY ix_jugadores_revisar (revisar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS torneos (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug                VARCHAR(120) NOT NULL,
  nombre              VARCHAR(160) NOT NULL,
  inicio              DATE NOT NULL,
  fin                 DATE NOT NULL,
  cierre_inscripcion  DATETIME NOT NULL,
  sede                VARCHAR(160) NOT NULL DEFAULT '',
  categorias          JSON NOT NULL,
  precio_cent         INT UNSIGNED NOT NULL COMMENT 'Precio por pareja; paga un solo jugador',
  estado              ENUM('borrador','abierto','cerrado','finalizado') NOT NULL DEFAULT 'borrador',
  premios             VARCHAR(400) NOT NULL DEFAULT '',
  imagen              VARCHAR(200) NOT NULL DEFAULT '',  -- media/torneos/<archivo>.webp
  creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_torneos_slug (slug),
  KEY ix_torneos_estado (estado, inicio),
  KEY ix_torneos_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inscripciones (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  torneo_id         INT UNSIGNED NOT NULL,
  categoria         VARCHAR(60) NOT NULL,
  jugador1_id       INT UNSIGNED NOT NULL,
  jugador2_id       INT UNSIGNED NOT NULL,
  inscrito_por      INT UNSIGNED NOT NULL,
  pagador_previsto  INT UNSIGNED NOT NULL,
  nombres_escritos  VARCHAR(400) NULL COMMENT 'JSON {"1":..,"2":..}: nombres tal como se escribieron en el formulario',
  estado            ENUM('pendiente','confirmada','cancelada') NOT NULL DEFAULT 'pendiente',
  pago_id           INT UNSIGNED NULL,
  resultado         VARCHAR(60) NULL,
  creado_en         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  confirmada_en     DATETIME NULL,
  KEY ix_ins_torneo (torneo_id, estado),
  KEY ix_ins_j1 (jugador1_id),
  KEY ix_ins_j2 (jugador2_id),
  CONSTRAINT fk_ins_torneo FOREIGN KEY (torneo_id) REFERENCES torneos(id),
  CONSTRAINT fk_ins_j1 FOREIGN KEY (jugador1_id) REFERENCES jugadores(id),
  CONSTRAINT fk_ins_j2 FOREIGN KEY (jugador2_id) REFERENCES jugadores(id),
  CONSTRAINT fk_ins_por FOREIGN KEY (inscrito_por) REFERENCES jugadores(id),
  CONSTRAINT fk_ins_pagador FOREIGN KEY (pagador_previsto) REFERENCES jugadores(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido          CHAR(12) NULL COMMENT 'Ds_Merchant_Order',
  inscripcion_id  INT UNSIGNED NOT NULL,
  pagador_id      INT UNSIGNED NOT NULL,
  importe_cent    INT UNSIGNED NOT NULL,
  estado          ENUM('iniciado','autorizado','denegado','cancelado') NOT NULL DEFAULT 'iniciado',
  ds_response     VARCHAR(8) NULL,
  autorizacion    VARCHAR(12) NULL,
  entorno         ENUM('pruebas','real') NOT NULL,
  creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resuelto_en     DATETIME NULL,
  UNIQUE KEY uk_pagos_pedido (pedido),
  KEY ix_pagos_estado (estado, resuelto_en),
  KEY ix_pagos_ins (inscripcion_id),
  CONSTRAINT fk_pagos_ins FOREIGN KEY (inscripcion_id) REFERENCES inscripciones(id),
  CONSTRAINT fk_pagos_pagador FOREIGN KEY (pagador_id) REFERENCES jugadores(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Enlaces mágicos: solo se guarda el hash del token, de un solo uso y con caducidad corta.
CREATE TABLE IF NOT EXISTS accesos_enlace (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email       VARCHAR(190) NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  expira_en   DATETIME NOT NULL,
  usado_en    DATETIME NULL,
  ip          VARCHAR(45) NOT NULL,
  creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_accesos_token (token_hash),
  KEY ix_accesos_email (email, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sesiones: la cookie lleva un valor aleatorio; aquí solo su hash.
CREATE TABLE IF NOT EXISTS sesiones (
  id_hash      CHAR(64) PRIMARY KEY,
  email        VARCHAR(190) NOT NULL,
  jugador_id   INT UNSIGNED NULL,
  creado_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  visto_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expira_en    DATETIME NOT NULL,
  ip           VARCHAR(45) NOT NULL,
  agente       VARCHAR(255) NOT NULL DEFAULT '',
  KEY ix_sesiones_expira (expira_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS limites (
  clave        CHAR(64) PRIMARY KEY,
  ventana      DATETIME NOT NULL,
  cuenta       INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor      VARCHAR(190) NOT NULL,
  accion     VARCHAR(60) NOT NULL,
  detalle    JSON NULL,
  ip         VARCHAR(45) NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_auditoria_fecha (creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Administración (separada de jugadores)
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


-- Historial de inscripciones de la web antigua (solo lectura)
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
