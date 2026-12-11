-- =====================================================================
-- EduJuego World - NPCs y misiones (Fases B, C, D, E)
--
-- REGLA: ni un ALTER TABLE sobre tablas existentes. Todo con prefijo
-- world_. Las misiones APUNTAN a niveles existentes; no duplican
-- preguntas, ni evaluaciones, ni calificaciones.
--
-- Aplicar sobre la base ya existente:
--   mysql -u usuario_bd -p edujuego < database/world_quests.sql
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. NPCs
-- ---------------------------------------------------------------------

-- Los NPC viven en la base de datos, no en JavaScript: agregar uno es un
-- INSERT, y el mundo lo dibuja en el siguiente ingreso.
DROP TABLE IF EXISTS `world_npcs`;
CREATE TABLE `world_npcs` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(40) NOT NULL,
  `name`        VARCHAR(80) NOT NULL,
  `role_label`  VARCHAR(60) NULL,          -- "Profesor", "Bibliotecaria"...
  `zone_code`   VARCHAR(40) NOT NULL DEFAULT 'plaza',
  `pos_x`       FLOAT NOT NULL DEFAULT 0,
  `pos_y`       FLOAT NOT NULL DEFAULT 0,
  `pos_z`       FLOAT NOT NULL DEFAULT 0,
  `rot_y`       FLOAT NOT NULL DEFAULT 0,
  `type`        ENUM('guia','misiones','tienda','biblioteca','laboratorio') NOT NULL DEFAULT 'guia',
  -- Apariencia: se dibuja con las mismas piezas que un avatar.
  `color_shirt` VARCHAR(7) NOT NULL DEFAULT '#7B4FC3',
  `color_skin`  VARCHAR(7) NOT NULL DEFAULT '#F1C48B',
  -- Dialogo sin mision asociada. Determinista y configurable.
  `greeting`    VARCHAR(255) NOT NULL DEFAULT 'Hola, que bueno verte por aqui.',
  `idle_line`   VARCHAR(255) NULL,
  `sort_order`  SMALLINT NOT NULL DEFAULT 0,
  `status`      ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_world_npc_code` (`code`),
  KEY `ix_world_npc_zone` (`zone_code`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Misiones
-- ---------------------------------------------------------------------

-- Una mision es una CAPA sobre un nivel existente.
--
-- No guarda preguntas, ni nota, ni intentos: todo eso vive en el motor
-- academico y se consulta desde ahi. La mision solo aporta narrativa
-- (titulo, historia, NPC) y una recompensa adicional opcional.
DROP TABLE IF EXISTS `world_quests`;
CREATE TABLE `world_quests` (
  `id`            SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`          VARCHAR(40) NOT NULL,
  `title`         VARCHAR(120) NOT NULL,
  `summary`       VARCHAR(255) NULL,        -- lo que dice el NPC al ofrecerla
  `description`   TEXT NULL,                -- historia completa
  `npc_id`        SMALLINT UNSIGNED NULL,
  `zone_code`     VARCHAR(40) NULL,

  -- EL ENLACE CON EL MOTOR ACADEMICO.
  -- Un nivel existente. NULL = mision narrativa sin evaluacion.
  `level_id`      INT UNSIGNED NULL,

  `type`          ENUM('principal','secundaria','evento') NOT NULL DEFAULT 'principal',
  `difficulty`    ENUM('facil','media','dificil') NOT NULL DEFAULT 'media',

  -- Recompensa ADICIONAL de la mision, aparte de los puntos que ya
  -- otorga el motor academico por responder bien. Puede ser 0.
  `bonus_points`  INT NOT NULL DEFAULT 0,
  `badge_code`    VARCHAR(40) NULL,

  -- Condicion para darla por superada. NULL = basta con completar el
  -- nivel segun las reglas del propio nivel.
  `min_score`     DECIMAL(5,2) NULL,

  -- Misiones encadenadas: esta se desbloquea al completar aquella.
  `requires_quest_id` SMALLINT UNSIGNED NULL,

  -- Eventos temporales ("Semana de Ejemplo").
  `starts_at`     DATETIME NULL,
  `ends_at`       DATETIME NULL,

  -- Preparado para misiones cooperativas, sin implementarlas aun.
  `party_size`    TINYINT UNSIGNED NOT NULL DEFAULT 1,

  `sort_order`    SMALLINT NOT NULL DEFAULT 0,
  `status`        ENUM('borrador','activo','inactivo') NOT NULL DEFAULT 'activo',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_world_quest_code` (`code`),
  KEY `ix_world_quest_level` (`level_id`),
  KEY `ix_world_quest_npc` (`npc_id`,`status`),
  CONSTRAINT `fk_world_quest_npc` FOREIGN KEY (`npc_id`)
    REFERENCES `world_npcs`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_world_quest_level` FOREIGN KEY (`level_id`)
    REFERENCES `levels`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_world_quest_requires` FOREIGN KEY (`requires_quest_id`)
    REFERENCES `world_quests`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Progreso del estudiante
-- ---------------------------------------------------------------------

-- Aqui NO se guarda la nota ni los puntos del quiz: se leen de
-- level_results. Esta tabla guarda solo lo que el motor academico no
-- sabe: si el estudiante acepto la mision y si ya cobro su bono.
DROP TABLE IF EXISTS `world_quest_states`;
CREATE TABLE `world_quest_states` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`     INT UNSIGNED NOT NULL,
  `quest_id`       SMALLINT UNSIGNED NOT NULL,
  `status`         ENUM('aceptada','completada','no_superada') NOT NULL DEFAULT 'aceptada',
  `accepted_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at`   DATETIME NULL,
  -- Marca de que el bono ya se entrego. La garantia real de no pagar
  -- dos veces esta en el indice UNIQUE de points_transactions; esto es
  -- para poder mostrarlo sin recalcular.
  `reward_granted` TINYINT(1) NOT NULL DEFAULT 0,
  `attempt_id`     BIGINT UNSIGNED NULL,   -- intento con el que se completo
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_world_quest_student` (`student_id`,`quest_id`),
  KEY `ix_world_quest_state_status` (`student_id`,`status`),
  CONSTRAINT `fk_wqs_student` FOREIGN KEY (`student_id`)
    REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wqs_quest` FOREIGN KEY (`quest_id`)
    REFERENCES `world_quests`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATOS INICIALES
-- =====================================================================

-- NPCs del campus
INSERT INTO `world_npcs`
  (`code`,`name`,`role_label`,`zone_code`,`pos_x`,`pos_z`,`rot_y`,`type`,`color_shirt`,`greeting`,`idle_line`,`sort_order`) VALUES
('ejemplo',      'Profesor Ejemplo', 'Guia del campus',  'plaza',      6,   6, 3.9, 'misiones',    '#7B4FC3',
 'Bienvenido a EduJuego World. Aqui cada evaluacion es una mision.',
 'Recorre el campus: siempre hay algo que aprender.', 1),
('mision',     'Ana, la exploradora', 'Encargada de misiones', 'misiones', 0, 20, 3.14, 'misiones', '#0B5ED7',
 'Por aqui reparto las misiones. Quieres ver las que tienes disponibles?',
 'Las misiones aparecen segun tus materias.', 2),
('biblio',     'Sor Lucia', 'Bibliotecaria', 'biblioteca', -22, -9, 0, 'biblioteca', '#2E9E5B',
 'La biblioteca guarda mas de lo que parece. Pronto habra desafios aqui.',
 'Silencio, que hay quien estudia.', 3),
('labo',       'Ing. Marcos', 'Laboratorio', 'laboratorio', 22, -9, 0, 'laboratorio', '#E8453C',
 'Cuidado con los experimentos. Necesitamos mentes despiertas.',
 'La ciencia empieza con una buena pregunta.', 4);

-- Insignias de mision. Reutilizan la tabla existente: no se crea un
-- sistema de logros paralelo.
INSERT INTO `badges` (`code`,`name`,`description`,`icon`,`rule_type`,`rule_value`,`status`) VALUES
('primera_mision', 'Primera mision',   'Completaste tu primera mision en EduJuego World', 'fa-flag',        'misiones_completadas', 1,  'activo'),
('cinco_misiones', 'Aventurero',       'Completaste cinco misiones',                      'fa-compass',     'misiones_completadas', 5,  'activo'),
('explorador_ejemplo','Explorador',      'Visitaste todas las zonas del campus',            'fa-map-location-dot', 'zonas_visitadas', 6,  'activo')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Frases de chat relacionadas con misiones.
INSERT INTO `world_phrases` (`text`,`emoji`,`category`,`sort_order`) VALUES
('Hacemos esta mision?',   '🎯', 'mision', 13),
('Encontre una mision',    '🔍', 'mision', 14),
('Vamos al laboratorio',   '🔬', 'mision', 15),
('Mision completada',      '🏁', 'mision', 16),
('Ya terminaste?',         '⏳', 'mision', 17);

-- ---------------------------------------------------------------------
-- PRIMERA MISION REAL
-- ---------------------------------------------------------------------
-- Se engancha al primer nivel PUBLICADO que exista, sea cual sea. Asi
-- funciona en cualquier instalacion sin tener que averiguar ids a mano.
-- Se prefiere un nivel que no sea el tutorial.

SET @level_id = (
  SELECT l.id FROM levels l
  WHERE l.status IN ('activo','publicado') AND l.is_tutorial = 0
  ORDER BY l.id LIMIT 1
);

-- Si no hay ninguno, se usa el tutorial.
SET @level_id = COALESCE(@level_id, (
  SELECT l.id FROM levels l
  WHERE l.status IN ('activo','publicado')
  ORDER BY l.id LIMIT 1
));

SET @npc_ejemplo = (SELECT id FROM world_npcs WHERE code = 'ejemplo');
SET @npc_mision = (SELECT id FROM world_npcs WHERE code = 'mision');

INSERT INTO `world_quests`
  (`code`,`title`,`summary`,`description`,`npc_id`,`zone_code`,`level_id`,`type`,`difficulty`,
   `bonus_points`,`badge_code`,`sort_order`,`status`)
SELECT
  'desafio_conocimiento',
  'El desafio del conocimiento',
  'Necesito a alguien que demuestre lo que ha aprendido. Te animas?',
  'El Profesor Ejemplo te propone poner a prueba lo aprendido en clase. Responde correctamente y demostraras que estas listo para desafios mayores.',
  @npc_ejemplo, 'plaza', @level_id, 'principal', 'media',
  50, 'primera_mision', 1, 'activo'
WHERE @level_id IS NOT NULL;

-- Segunda mision, encadenada a la primera, en la zona de misiones.
SET @quest_uno = (SELECT id FROM world_quests WHERE code = 'desafio_conocimiento');

INSERT INTO `world_quests`
  (`code`,`title`,`summary`,`description`,`npc_id`,`zone_code`,`level_id`,`type`,`difficulty`,
   `bonus_points`,`requires_quest_id`,`sort_order`,`status`)
SELECT
  'segundo_reto',
  'El segundo reto',
  'Si superaste el primer desafio, tengo algo mas exigente para ti.',
  'Ana guarda una segunda prueba para quienes ya demostraron lo que saben.',
  @npc_mision, 'misiones',
  (SELECT l.id FROM levels l
    WHERE l.status IN ('activo','publicado') AND l.is_tutorial = 0 AND l.id <> @level_id
    ORDER BY l.id LIMIT 1),
  'principal', 'dificil', 80, @quest_uno, 2, 'activo'
WHERE @quest_uno IS NOT NULL
  AND EXISTS (
    SELECT 1 FROM levels l
    WHERE l.status IN ('activo','publicado') AND l.is_tutorial = 0 AND l.id <> @level_id
  );

-- Comprobacion: que quedo enganchado
SELECT q.code, q.title, q.level_id, l.name AS nivel, n.name AS npc
FROM world_quests q
LEFT JOIN levels l ON l.id = q.level_id
LEFT JOIN world_npcs n ON n.id = q.npc_id;
