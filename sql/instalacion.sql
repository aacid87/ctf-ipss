-- Hacking Game IPSS: script de instalación de la base de datos.
-- Se ejecuta como administrador sobre una base ya creada (db_ctf_ipss).
-- No crea la base ni usuarios, y no contiene credenciales ni banderas.
-- Compatible con MariaDB 10.4, 10.11 y 11, y con MySQL 8.

SET NAMES utf8mb4;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  correo VARCHAR(190) NOT NULL UNIQUE,
  clave_hash VARCHAR(255) NOT NULL,
  rol ENUM('participante','docente','administrador') NOT NULL DEFAULT 'participante',
  estado ENUM('pendiente','aprobado','bloqueado') NOT NULL DEFAULT 'pendiente',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cuentas de la plataforma; contraseñas con password_hash()';

CREATE TABLE solicitudes_registro (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  ip VARCHAR(45) NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revisado_por INT UNSIGNED NULL,
  revisado_en DATETIME NULL,
  resultado ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
  CONSTRAINT fk_solicitud_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_solicitud_revisor FOREIGN KEY (revisado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Solicitudes de cuenta: ventana de registro y aprobación manual (P-09)';

CREATE TABLE configuracion (
  clave VARCHAR(64) PRIMARY KEY,
  valor VARCHAR(255) NOT NULL,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Parámetros que el administrador cambia sin tocar código, como la ventana de registro';

CREATE TABLE eventos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NULL,
  accion VARCHAR(64) NOT NULL,
  detalle VARCHAR(255) NULL,
  ip VARCHAR(45) NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_eventos_fecha (creado_en),
  CONSTRAINT fk_evento_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Auditoría: quién hizo qué, cuándo y desde qué IP';

CREATE TABLE desafios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo CHAR(4) NOT NULL UNIQUE,
  nombre VARCHAR(120) NOT NULL,
  categoria ENUM('web','vulnerabilidades','criptografia','forense') NOT NULL,
  dificultad TINYINT UNSIGNED NOT NULL,
  puntaje_bandera SMALLINT UNSIGNED NOT NULL,
  puntaje_analisis SMALLINT UNSIGNED NOT NULL,
  enunciado TEXT NOT NULL,
  pregunta VARCHAR(255) NOT NULL,
  publicado TINYINT(1) NOT NULL DEFAULT 0,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Los ocho desafíos (D-01 a D-08) y su estado de publicación';

CREATE TABLE challenge_flags (
  desafio_id INT UNSIGNED PRIMARY KEY,
  flag_hmac CHAR(64) NOT NULL,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_flag_desafio FOREIGN KEY (desafio_id) REFERENCES desafios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='HMAC-SHA256 de cada bandera con la clave de config.php; nunca la bandera en texto plano';

CREATE TABLE pistas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  desafio_id INT UNSIGNED NOT NULL,
  orden TINYINT UNSIGNED NOT NULL,
  texto TEXT NOT NULL,
  costo SMALLINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_pista_orden (desafio_id, orden),
  CONSTRAINT fk_pista_desafio FOREIGN KEY (desafio_id) REFERENCES desafios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Las dos pistas de cada desafío y su costo en puntos';

CREATE TABLE pistas_usadas (
  usuario_id INT UNSIGNED NOT NULL,
  pista_id INT UNSIGNED NOT NULL,
  abierta_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (usuario_id, pista_id),
  CONSTRAINT fk_usada_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_usada_pista FOREIGN KEY (pista_id) REFERENCES pistas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Qué pista abrió cada participante y cuándo, para descontar puntaje';

CREATE TABLE envios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  desafio_id INT UNSIGNED NOT NULL,
  respuesta_hmac CHAR(64) NOT NULL,
  correcta TINYINT(1) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  enviado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_envios_limite (usuario_id, desafio_id, enviado_en),
  CONSTRAINT fk_envio_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_envio_desafio FOREIGN KEY (desafio_id) REFERENCES desafios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cada intento de bandera; se guarda el HMAC de la respuesta, nunca el texto';

CREATE TABLE analisis (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  desafio_id INT UNSIGNED NOT NULL,
  texto TEXT NOT NULL,
  enviado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_analisis (usuario_id, desafio_id),
  CONSTRAINT fk_analisis_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_analisis_desafio FOREIGN KEY (desafio_id) REFERENCES desafios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='El análisis de media página de cada participante por desafío';

CREATE TABLE evaluaciones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  analisis_id INT UNSIGNED NOT NULL UNIQUE,
  docente_id INT UNSIGNED NULL,
  causa TINYINT UNSIGNED NOT NULL,
  correccion TINYINT UNSIGNED NOT NULL,
  evidencia TINYINT UNSIGNED NOT NULL,
  claridad TINYINT UNSIGNED NOT NULL,
  comentario TEXT NULL,
  evaluado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_eval_analisis FOREIGN KEY (analisis_id) REFERENCES analisis(id) ON DELETE CASCADE,
  CONSTRAINT fk_eval_docente FOREIGN KEY (docente_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Puntaje del docente en los cuatro criterios de la rúbrica';
