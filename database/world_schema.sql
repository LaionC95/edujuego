-- =====================================================================
-- EduJuego World - Esquema del mundo 3D
--
-- REGLA: este archivo NO altera ni una sola tabla existente. Todo lo
-- nuevo lleva el prefijo world_. Si el modulo se desactiva, EduJuego
-- sigue funcionando exactamente igual.
--
-- Aplicar sobre la base de datos ya existente:
--   mysql -u usuario_bd -p edujuego < database/world_schema.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. PERFIL DE JUEGO
-- ---------------------------------------------------------------------

-- Un registro por estudiante que ha entrado al mundo alguna vez.
--
-- Aqui NO se guarda XP ni saldo: el XP se DERIVA de points_transactions
-- y el saldo de student_points_balance. Dos contadores del mismo dato
-- terminan divergiendo siempre, y el libro mayor ya es la fuente de
-- verdad auditable.
DROP TABLE IF EXISTS `world_players`;
CREATE TABLE `world_players` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`      INT UNSIGNED NOT NULL,
  `avatar_color`    VARCHAR(7)  NOT NULL DEFAULT '#4FC3F7',
  `avatar_shirt`    VARCHAR(7)  NOT NULL DEFAULT '#0B5ED7',
  -- Reservado para la personalizacion futura (ropa, accesorios, skins).
  -- JSON en TEXT porque MySQL 5.7 en modo compatible no siempre trae
  -- el tipo JSON habilitado.
  `appearance`      TEXT NULL,
  `last_zone_code`  VARCHAR(40) NULL,
  `spawn_x`         FLOAT NOT NULL DEFAULT 0,
  `spawn_z`         FLOAT NOT NULL DEFAULT 8,
  `total_visits`    INT UNSIGNED NOT NULL DEFAULT 0,
  `seconds_played`  INT UNSIGNED NOT NULL DEFAULT 0,
  `first_seen_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_at`    DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_world_player_student` (`student_id`),
  CONSTRAINT `fk_world_player_student` FOREIGN KEY (`student_id`)
    REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. PRESENCIA EN TIEMPO REAL
-- ---------------------------------------------------------------------

-- Quien esta conectado ahora mismo y donde. Datos efimeros: se
-- sobrescriben en cada sincronizacion y se purgan por inactividad.
--
-- Una fila por jugador conectado (UNIQUE por student_id), no un historial:
-- el volumen se mantiene acotado sin importar cuanto dure la sesion.
DROP TABLE IF EXISTS `world_presence`;
CREATE TABLE `world_presence` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`   INT UNSIGNED NOT NULL,
  `display_name` VARCHAR(90) NOT NULL,   -- ya resuelto segun la politica de privacidad
  `course_name`  VARCHAR(80) NULL,
  `zone_code`    VARCHAR(40) NOT NULL DEFAULT 'plaza',
  `pos_x`        FLOAT NOT NULL DEFAULT 0,
  `pos_y`        FLOAT NOT NULL DEFAULT 0,
  `pos_z`        FLOAT NOT NULL DEFAULT 0,
  `rot_y`        FLOAT NOT NULL DEFAULT 0,
  `state`        ENUM('idle','walk','run') NOT NULL DEFAULT 'idle',
  `avatar_color` VARCHAR(7) NOT NULL DEFAULT '#4FC3F7',
  `avatar_shirt` VARCHAR(7) NOT NULL DEFAULT '#0B5ED7',
  -- Ultima frase emitida, para que quien acaba de llegar la vea sin
  -- necesitar una consulta aparte.
  `phrase_id`    SMALLINT UNSIGNED NULL,
  `phrase_at`    DATETIME NULL,
  `joined_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_world_presence_student` (`student_id`),
  KEY `ix_world_presence_activity` (`updated_at`),
  KEY `ix_world_presence_zone` (`zone_code`,`updated_at`),
  CONSTRAINT `fk_world_presence_student` FOREIGN KEY (`student_id`)
    REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. ZONAS DEL CAMPUS
-- ---------------------------------------------------------------------

-- El mapa se describe en datos, no en codigo. Agregar o mover un
-- edificio no obliga a tocar JavaScript.
DROP TABLE IF EXISTS `world_zones`;
CREATE TABLE `world_zones` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(40) NOT NULL,
  `name`        VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NULL,
  `icon`        VARCHAR(40) NULL,
  `color`       VARCHAR(7)  NOT NULL DEFAULT '#0B5ED7',
  `center_x`    FLOAT NOT NULL DEFAULT 0,
  `center_z`    FLOAT NOT NULL DEFAULT 0,
  `size_x`      FLOAT NOT NULL DEFAULT 10,
  `size_z`      FLOAT NOT NULL DEFAULT 10,
  `height`      FLOAT NOT NULL DEFAULT 5,
  -- Que ocurre al entrar: nada, abrir la tienda, abrir trofeos, etc.
  `action`      VARCHAR(40) NULL,
  `sort_order`  SMALLINT NOT NULL DEFAULT 0,
  `status`      ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_world_zone_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. CHAT DE FRASES PREDEFINIDAS
-- ---------------------------------------------------------------------

-- Sin texto libre: son menores de edad. El cliente envia un ID, nunca
-- una cadena. Agregar frases es un INSERT, no un despliegue.
DROP TABLE IF EXISTS `world_phrases`;
CREATE TABLE `world_phrases` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `text`       VARCHAR(80) NOT NULL,
  `emoji`      VARCHAR(16) NULL,
  `category`   VARCHAR(30) NOT NULL DEFAULT 'general',
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `status`     ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  KEY `ix_world_phrases_order` (`status`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registro de frases emitidas. Sirve para moderacion y para reconstruir
-- una conversacion si hiciera falta revisarla.
DROP TABLE IF EXISTS `world_chat_events`;
CREATE TABLE `world_chat_events` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `phrase_id`  SMALLINT UNSIGNED NOT NULL,
  `zone_code`  VARCHAR(40) NOT NULL DEFAULT 'plaza',
  `pos_x`      FLOAT NOT NULL DEFAULT 0,
  `pos_z`      FLOAT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_world_chat_recent` (`created_at`),
  KEY `ix_world_chat_student` (`student_id`,`created_at`),
  CONSTRAINT `fk_world_chat_student` FOREIGN KEY (`student_id`)
    REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_world_chat_phrase` FOREIGN KEY (`phrase_id`)
    REFERENCES `world_phrases`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. TELEMETRIA
-- ---------------------------------------------------------------------

-- Registro de eventos del mundo. No es un sistema analitico: es la base
-- para poder construirlo despues sin haber perdido los datos.
DROP TABLE IF EXISTS `world_telemetry`;
CREATE TABLE `world_telemetry` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NULL,
  `event`      VARCHAR(40) NOT NULL,   -- entrada, salida, zona, npc, mision
  `detail`     VARCHAR(180) NULL,
  `zone_code`  VARCHAR(40) NULL,
  `value_int`  INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_world_telemetry_event` (`event`,`created_at`),
  KEY `ix_world_telemetry_student` (`student_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- DATOS INICIALES
-- =====================================================================

-- Campus: plaza central y seis edificios alrededor.
-- Coordenadas en metros; el jugador aparece en (0, 8).
INSERT INTO `world_zones`
  (`code`,`name`,`description`,`icon`,`color`,`center_x`,`center_z`,`size_x`,`size_z`,`height`,`action`,`sort_order`) VALUES
('plaza',       'Plaza principal', 'El corazon del campus. Punto de encuentro.',        'fa-tree',            '#2E9E5B',   0,   0, 30, 30, 0, NULL,        1),
('biblioteca',  'Biblioteca',      'Lecturas, recursos y desafios de comprension.',     'fa-book-open',       '#8E5A3C', -22, -16, 14, 12, 6, 'proximo',   2),
('laboratorio', 'Laboratorio',     'Experimentos y misiones de Ciencias.',              'fa-flask',           '#7B4FC3',  22, -16, 14, 12, 6, 'proximo',   3),
('computacion', 'Sala de computacion','Tecnologia, informatica y desafios digitales.',  'fa-desktop',         '#0277BD', -22,  16, 14, 12, 6, 'proximo',   4),
('trofeos',     'Salon de trofeos','Tus insignias y reconocimientos.',                  'fa-trophy',          '#FFB020',  22,  16, 14, 12, 6, 'trofeos',   5),
('tienda',      'Tienda EduJuego', 'Canjea tus puntos por recompensas.',                'fa-gift',            '#E8453C',   0, -24, 12, 10, 6, 'tienda',    6),
('misiones',    'Zona de misiones','Consulta tus misiones disponibles y activas.',      'fa-bullseye',        '#0B5ED7',   0,  24, 12, 10, 6, 'misiones',  7);

INSERT INTO `world_phrases` (`text`,`emoji`,`category`,`sort_order`) VALUES
('Hola',                      '👋', 'saludo',   1),
('Nos vemos',                 '👋', 'saludo',   2),
('Vamos',                     '🏃', 'accion',   3),
('Quieres hacer una mision?', '🎯', 'accion',   4),
('Vamos a la biblioteca',     '📚', 'accion',   5),
('Necesito ayuda',            '🙋', 'accion',   6),
('Buena suerte',              '🍀', 'animo',    7),
('Lo logre',                  '🎉', 'animo',    8),
('Excelente',                 '👏', 'animo',    9),
('Me rio',                    '😂', 'emoji',   10),
('Aplausos',                  '👏', 'emoji',   11),
('Campeon',                   '🏆', 'emoji',   12);

-- Ajustes del modulo. Se leen con el SettingsService existente.
INSERT INTO `system_settings` (`setting_key`,`setting_value`,`setting_group`,`description`) VALUES
('world_enabled',        '1',  'mundo', 'Habilita el acceso a EduJuego World'),
('world_sync_hz',        '4',  'mundo', 'Sincronizaciones por segundo del cliente'),
('world_presence_ttl',   '20', 'mundo', 'Segundos sin sincronizar tras los que se considera desconectado'),
('world_max_players',    '40', 'mundo', 'Maximo de jugadores simultaneos permitidos'),
('world_chat_cooldown',  '3',  'mundo', 'Segundos minimos entre frases de un mismo jugador')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);
