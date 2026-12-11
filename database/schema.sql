-- =====================================================================
-- EduJuego - Plataforma de Evaluacion Gamificada
-- Esquema de base de datos
-- Motor: MySQL 5.7+ / MariaDB 10.3+   |   InnoDB   |   utf8mb4
-- =====================================================================
-- Convenciones:
--   * Todas las tablas InnoDB (necesario para FK y transacciones).
--   * utf8mb4_unicode_ci para soportar tildes, enies y emojis.
--   * Eliminacion logica mediante columna `status` (nunca DELETE fisico
--     sobre informacion academica).
--   * Fechas de auditoria created_at / updated_at en todas las entidades.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `edujuego`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `edujuego`;

-- ---------------------------------------------------------------------
-- 1. SEGURIDAD / IDENTIDAD
-- ---------------------------------------------------------------------

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(20)  NOT NULL,          -- admin | docente | estudiante
  `name`        VARCHAR(60)  NOT NULL,
  `description` VARCHAR(180) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla unica de identidad para los tres roles (autenticacion centralizada).
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cedula`               VARCHAR(20)  NOT NULL,   -- usuario de acceso
  `password_hash`        VARCHAR(255) NOT NULL,   -- password_hash() BCRYPT
  `role_id`              TINYINT UNSIGNED NOT NULL,
  `first_name`           VARCHAR(80)  NOT NULL,
  `last_name`            VARCHAR(80)  NOT NULL,
  `email`                VARCHAR(120) NULL,
  `photo_path`           VARCHAR(255) NULL,
  `must_change_password` TINYINT(1)   NOT NULL DEFAULT 0,
  `failed_attempts`      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until`         DATETIME     NULL,
  `last_login_at`        DATETIME     NULL,
  `status`               ENUM('activo','inactivo','eliminado') NOT NULL DEFAULT 'activo',
  `created_at`           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_cedula` (`cedula`),
  KEY `ix_users_role_status` (`role_id`,`status`),
  KEY `ix_users_lastname` (`last_name`,`first_name`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Control de fuerza bruta. Se registra por cedula + IP.
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cedula`     VARCHAR(20) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `success`    TINYINT(1)  NOT NULL DEFAULT 0,
  `user_agent` VARCHAR(255) NULL,
  `created_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_login_attempts_lookup` (`cedula`,`created_at`),
  KEY `ix_login_attempts_ip` (`ip_address`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sesiones activas (permite cerrar sesiones remotamente y auditar).
DROP TABLE IF EXISTS `user_sessions`;
CREATE TABLE `user_sessions` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED NOT NULL,
  `session_token`  CHAR(64)     NOT NULL,
  `ip_address`     VARCHAR(45)  NULL,
  `user_agent`     VARCHAR(255) NULL,
  `last_activity`  DATETIME     NOT NULL,
  `revoked_at`     DATETIME     NULL,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_sessions_token` (`session_token`),
  KEY `ix_user_sessions_user` (`user_id`,`last_activity`),
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. ESTRUCTURA ACADEMICA
-- ---------------------------------------------------------------------

DROP TABLE IF EXISTS `academic_years`;
CREATE TABLE `academic_years` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(20) NOT NULL,           -- 2026-2027
  `start_date` DATE        NOT NULL,
  `end_date`   DATE        NOT NULL,
  `is_current` TINYINT(1)  NOT NULL DEFAULT 0,
  `status`     ENUM('planificacion','activo','cerrado','eliminado') NOT NULL DEFAULT 'planificacion',
  `created_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_academic_years_name` (`name`),
  KEY `ix_academic_years_current` (`is_current`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Periodos configurables: quimestre, trimestre, parcial, bloque, etc.
DROP TABLE IF EXISTS `academic_periods`;
CREATE TABLE `academic_periods` (
  `id`               SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `academic_year_id` SMALLINT UNSIGNED NOT NULL,
  `name`             VARCHAR(60) NOT NULL,     -- "Quimestre 1", "Parcial 2"...
  `ordinal`          TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `start_date`       DATE       NOT NULL,
  `end_date`         DATE       NOT NULL,
  `is_current`       TINYINT(1) NOT NULL DEFAULT 0,
  `status`           ENUM('activo','inactivo','cerrado','eliminado') NOT NULL DEFAULT 'activo',
  `created_at`       DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_periods_year_name` (`academic_year_id`,`name`),
  KEY `ix_periods_current` (`is_current`,`status`),
  CONSTRAINT `fk_periods_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id`               SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `academic_year_id` SMALLINT UNSIGNED NOT NULL,
  `grade_level`      VARCHAR(40) NOT NULL,     -- "10mo", "8vo", "1ro BGU"
  `parallel`         VARCHAR(10) NOT NULL,     -- "A", "B"
  `display_name`     VARCHAR(60) NOT NULL,     -- "10mo A"
  `sort_order`       SMALLINT NOT NULL DEFAULT 0,
  `status`           ENUM('activo','inactivo','eliminado') NOT NULL DEFAULT 'activo',
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_year_grade_parallel` (`academic_year_id`,`grade_level`,`parallel`),
  KEY `ix_courses_status` (`status`),
  CONSTRAINT `fk_courses_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subjects`;
CREATE TABLE `subjects` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80)  NOT NULL,
  `description` VARCHAR(255) NULL,
  `icon`        VARCHAR(60)  NULL,             -- clase Font Awesome
  `color`       VARCHAR(9)   NULL,             -- #RRGGBB para la cartilla
  `image_path`  VARCHAR(255) NULL,
  `sort_order`  SMALLINT     NOT NULL DEFAULT 0,
  `status`      ENUM('activo','inactivo','eliminado') NOT NULL DEFAULT 'activo',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subjects_name` (`name`),
  KEY `ix_subjects_status_order` (`status`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Perfil de estudiante (datos minimos: principio de minimizacion).
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `alias`       VARCHAR(40)  NULL,             -- apodo para rankings publicos
  `avatar_path` VARCHAR(255) NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_user` (`user_id`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Matricula: un estudiante pertenece a un curso POR ANIO LECTIVO.
-- Esto permite conservar el historial cuando el estudiante promociona.
DROP TABLE IF EXISTS `student_enrollments`;
CREATE TABLE `student_enrollments` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`       INT UNSIGNED NOT NULL,
  `course_id`        SMALLINT UNSIGNED NOT NULL,
  `academic_year_id` SMALLINT UNSIGNED NOT NULL,
  `status`           ENUM('activo','retirado','finalizado') NOT NULL DEFAULT 'activo',
  `enrolled_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enrollment_student_year` (`student_id`,`academic_year_id`),
  KEY `ix_enrollment_course` (`course_id`,`status`),
  CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`),
  CONSTRAINT `fk_enrollment_course`  FOREIGN KEY (`course_id`)  REFERENCES `courses`(`id`),
  CONSTRAINT `fk_enrollment_year`    FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `teachers`;
CREATE TABLE `teachers` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `title`      VARCHAR(40) NULL,               -- Lic., Ing., Msc.
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teachers_user` (`user_id`),
  CONSTRAINT `fk_teachers_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DISTRIBUTIVO: curso + materia + docente + periodo.
-- Es la unidad de permisos del docente: todo lo que el docente puede
-- administrar cuelga de aqui.
DROP TABLE IF EXISTS `teacher_assignments`;
CREATE TABLE `teacher_assignments` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id`         INT UNSIGNED NOT NULL,
  `course_id`          SMALLINT UNSIGNED NOT NULL,
  `subject_id`         SMALLINT UNSIGNED NOT NULL,
  `academic_period_id` SMALLINT UNSIGNED NOT NULL,
  `status`             ENUM('activo','inactivo','eliminado') NOT NULL DEFAULT 'activo',
  `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  -- Una materia en un curso y periodo tiene un unico docente responsable.
  UNIQUE KEY `uq_assignment_course_subject_period` (`course_id`,`subject_id`,`academic_period_id`),
  KEY `ix_assignment_teacher` (`teacher_id`,`status`),
  KEY `ix_assignment_period` (`academic_period_id`,`status`),
  CONSTRAINT `fk_assignment_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`),
  CONSTRAINT `fk_assignment_course`  FOREIGN KEY (`course_id`)  REFERENCES `courses`(`id`),
  CONSTRAINT `fk_assignment_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`),
  CONSTRAINT `fk_assignment_period`  FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. CONTENIDO: CARTILLAS, NIVELES, BANCO DE PREGUNTAS
-- ---------------------------------------------------------------------

-- La cartilla cuelga del distributivo => hereda curso + materia + periodo
-- + docente. Asi el control de acceso es una sola verificacion.
DROP TABLE IF EXISTS `subject_cards`;
CREATE TABLE `subject_cards` (
  `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_assignment_id` INT UNSIGNED NOT NULL,
  `name`                  VARCHAR(120) NOT NULL,
  `description`           VARCHAR(400) NULL,
  `icon`                  VARCHAR(60)  NULL,
  `image_path`            VARCHAR(255) NULL,
  `background_path`       VARCHAR(255) NULL,
  `color`                 VARCHAR(9)   NULL,
  `sort_order`            SMALLINT NOT NULL DEFAULT 0,
  `status`                ENUM('borrador','activo','inactivo','eliminado') NOT NULL DEFAULT 'borrador',
  `created_by`            INT UNSIGNED NULL,
  `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_cards_assignment` (`teacher_assignment_id`,`status`),
  CONSTRAINT `fk_cards_assignment` FOREIGN KEY (`teacher_assignment_id`) REFERENCES `teacher_assignments`(`id`),
  CONSTRAINT `fk_cards_creator`    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `levels`;
CREATE TABLE `levels` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_card_id`    INT UNSIGNED NOT NULL,
  `name`               VARCHAR(120) NOT NULL,
  `description`        TEXT NULL,
  `intro_content`      TEXT NULL,               -- usado por el Nivel 0 (tutorial)
  `background_path`    VARCHAR(255) NULL,
  `image_path`         VARCHAR(255) NULL,
  `level_number`       SMALLINT NOT NULL DEFAULT 0,   -- 0 = tutorial
  `is_tutorial`        TINYINT(1) NOT NULL DEFAULT 0,
  `time_limit_seconds` INT UNSIGNED NOT NULL DEFAULT 600,
  `question_count`     SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  `max_score`          DECIMAL(5,2) NOT NULL DEFAULT 10.00,  -- calificacion academica
  `attempts_allowed`   SMALLINT UNSIGNED NOT NULL DEFAULT 1, -- 0 = ilimitados
  `unlock_mode`        ENUM('libre','secuencial','calificacion_minima') NOT NULL DEFAULT 'secuencial',
  `min_score_to_unlock` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `requires_level_id`  INT UNSIGNED NULL,
  `result_policy`      ENUM('mejor_calificacion','mayor_puntaje','ultimo_intento') NOT NULL DEFAULT 'mejor_calificacion',
  `randomize_questions` TINYINT(1) NOT NULL DEFAULT 1,
  `randomize_options`   TINYINT(1) NOT NULL DEFAULT 1,
  `show_explanations`   TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order`         SMALLINT NOT NULL DEFAULT 0,
  `status`             ENUM('borrador','publicado','activo','inactivo','bloqueado','eliminado') NOT NULL DEFAULT 'borrador',
  `published_at`       DATETIME NULL,
  `closes_at`          DATETIME NULL,
  `created_by`         INT UNSIGNED NULL,
  `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_levels_card_order` (`subject_card_id`,`sort_order`),
  KEY `ix_levels_status` (`status`,`published_at`),
  CONSTRAINT `fk_levels_card`     FOREIGN KEY (`subject_card_id`) REFERENCES `subject_cards`(`id`),
  CONSTRAINT `fk_levels_requires` FOREIGN KEY (`requires_level_id`) REFERENCES `levels`(`id`),
  CONSTRAINT `fk_levels_creator`  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `question_categories`;
CREATE TABLE `question_categories` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id` SMALLINT UNSIGNED NULL,          -- NULL = categoria global
  `name`       VARCHAR(80) NOT NULL,
  `status`     ENUM('activo','inactivo','eliminado') NOT NULL DEFAULT 'activo',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_qcat_subject_name` (`subject_id`,`name`),
  CONSTRAINT `fk_qcat_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catalogo de tipos de pregunta. Agregar un tipo nuevo = insertar una
-- fila + una clase renderer/evaluator. No requiere alterar el esquema.
DROP TABLE IF EXISTS `question_types`;
CREATE TABLE `question_types` (
  `id`           TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`         VARCHAR(30) NOT NULL,   -- opcion_multiple, verdadero_falso...
  `name`         VARCHAR(80) NOT NULL,
  `handler`      VARCHAR(80) NOT NULL,   -- clase PHP evaluadora
  `is_available` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order`   SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_question_types_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- BANCO DE PREGUNTAS: independiente de los niveles.
DROP TABLE IF EXISTS `questions`;
CREATE TABLE `questions` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id`       SMALLINT UNSIGNED NOT NULL,
  `category_id`      SMALLINT UNSIGNED NULL,
  `question_type_id` TINYINT UNSIGNED NOT NULL,
  `statement`        TEXT NOT NULL,
  `image_path`       VARCHAR(255) NULL,
  `media_path`       VARCHAR(255) NULL,      -- audio/video futuro
  `background_path`  VARCHAR(255) NULL,
  `difficulty`       ENUM('facil','media','dificil') NOT NULL DEFAULT 'media',
  `points`           SMALLINT UNSIGNED NOT NULL DEFAULT 10,  -- puntos gamificados
  `explanation`      TEXT NULL,
  `tags`             VARCHAR(255) NULL,
  `payload`          TEXT NULL,              -- config extra por tipo (JSON)
  `version`          INT UNSIGNED NOT NULL DEFAULT 1,
  `usage_count`      INT UNSIGNED NOT NULL DEFAULT 0,
  `author_user_id`   INT UNSIGNED NULL,
  `status`           ENUM('borrador','activo','inactivo','eliminado') NOT NULL DEFAULT 'activo',
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_questions_subject_status` (`subject_id`,`status`),
  KEY `ix_questions_category` (`category_id`,`status`),
  KEY `ix_questions_author` (`author_user_id`),
  KEY `ix_questions_difficulty` (`difficulty`,`status`),
  CONSTRAINT `fk_questions_subject`  FOREIGN KEY (`subject_id`)  REFERENCES `subjects`(`id`),
  CONSTRAINT `fk_questions_category` FOREIGN KEY (`category_id`) REFERENCES `question_categories`(`id`),
  CONSTRAINT `fk_questions_type`     FOREIGN KEY (`question_type_id`) REFERENCES `question_types`(`id`),
  CONSTRAINT `fk_questions_author`   FOREIGN KEY (`author_user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `question_options`;
CREATE TABLE `question_options` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` INT UNSIGNED NOT NULL,
  `label`       CHAR(1) NOT NULL,          -- A, B, C, D
  `option_text` TEXT NOT NULL,
  `image_path`  VARCHAR(255) NULL,
  `is_correct`  TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_options_question_label` (`question_id`,`label`),
  KEY `ix_options_question` (`question_id`,`sort_order`),
  CONSTRAINT `fk_options_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vinculo N:M banco <-> nivel. Una pregunta se reutiliza sin duplicarse.
DROP TABLE IF EXISTS `level_questions`;
CREATE TABLE `level_questions` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `level_id`       INT UNSIGNED NOT NULL,
  `question_id`    INT UNSIGNED NOT NULL,
  `points_override` SMALLINT UNSIGNED NULL,
  `sort_order`     SMALLINT NOT NULL DEFAULT 0,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_level_question` (`level_id`,`question_id`),
  KEY `ix_level_questions_question` (`question_id`),
  CONSTRAINT `fk_lq_level`    FOREIGN KEY (`level_id`)    REFERENCES `levels`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lq_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. INTENTOS Y RESPUESTAS (nucleo de integridad)
-- ---------------------------------------------------------------------

DROP TABLE IF EXISTS `student_attempts`;
CREATE TABLE `student_attempts` (
  `id`                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`         INT UNSIGNED NOT NULL,
  `level_id`           INT UNSIGNED NOT NULL,
  `attempt_number`     SMALLINT UNSIGNED NOT NULL,
  -- Contexto congelado para reportes historicos:
  `course_id`          SMALLINT UNSIGNED NULL,
  `academic_period_id` SMALLINT UNSIGNED NULL,
  `subject_id`         SMALLINT UNSIGNED NULL,
  `started_at`         DATETIME NOT NULL,
  `expires_at`         DATETIME NOT NULL,      -- calculado en servidor
  `finished_at`        DATETIME NULL,
  `time_limit_seconds` INT UNSIGNED NOT NULL,
  `time_used_seconds`  INT UNSIGNED NULL,
  `status`             ENUM('en_progreso','completado','expirado','cancelado') NOT NULL DEFAULT 'en_progreso',
  `total_questions`    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `correct_count`      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `incorrect_count`    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `unanswered_count`   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `score`              DECIMAL(5,2) NULL,      -- calificacion academica
  `max_score`          DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  `points_earned`      INT NOT NULL DEFAULT 0, -- puntos gamificados
  `points_credited`    TINYINT(1) NOT NULL DEFAULT 0, -- idempotencia
  `ip_address`         VARCHAR(45) NULL,
  `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  -- Impide crear dos veces el mismo intento (doble click / doble POST).
  UNIQUE KEY `uq_attempt_student_level_number` (`student_id`,`level_id`,`attempt_number`),
  KEY `ix_attempts_level_status` (`level_id`,`status`),
  KEY `ix_attempts_student_status` (`student_id`,`status`),
  KEY `ix_attempts_period_course` (`academic_period_id`,`course_id`),
  KEY `ix_attempts_finished` (`finished_at`),
  CONSTRAINT `fk_attempts_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`),
  CONSTRAINT `fk_attempts_level`   FOREIGN KEY (`level_id`)   REFERENCES `levels`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SNAPSHOT: las preguntas que realmente recibio el estudiante, copiadas
-- al momento de iniciar el intento. Si el docente edita la pregunta
-- despues, el resultado historico NO cambia.
DROP TABLE IF EXISTS `attempt_questions`;
CREATE TABLE `attempt_questions` (
  `id`                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id`           BIGINT UNSIGNED NOT NULL,
  `question_id`          INT UNSIGNED NOT NULL,
  `question_version`     INT UNSIGNED NOT NULL DEFAULT 1,
  `position`             SMALLINT UNSIGNED NOT NULL,
  `snapshot_statement`   TEXT NOT NULL,
  `snapshot_options`     TEXT NOT NULL,     -- JSON: [{label,text,image}]
  `snapshot_correct`     VARCHAR(20) NOT NULL,
  `snapshot_explanation` TEXT NULL,
  `snapshot_image_path`  VARCHAR(255) NULL,
  `snapshot_points`      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `snapshot_type_code`   VARCHAR(30) NOT NULL DEFAULT 'opcion_multiple',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_aq_attempt_question` (`attempt_id`,`question_id`),
  UNIQUE KEY `uq_aq_attempt_position` (`attempt_id`,`position`),
  KEY `ix_aq_question` (`question_id`),
  CONSTRAINT `fk_aq_attempt`  FOREIGN KEY (`attempt_id`)  REFERENCES `student_attempts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aq_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Una fila por pregunta respondida. El UNIQUE sobre attempt_question_id
-- hace fisicamente imposible responder dos veces la misma pregunta.
DROP TABLE IF EXISTS `student_answers`;
CREATE TABLE `student_answers` (
  `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_question_id` BIGINT UNSIGNED NOT NULL,
  `attempt_id`          BIGINT UNSIGNED NOT NULL,
  `student_id`          INT UNSIGNED NOT NULL,
  `selected_value`      VARCHAR(20) NULL,      -- NULL = no respondida
  `correct_value`       VARCHAR(20) NOT NULL,
  `is_correct`          TINYINT(1) NOT NULL DEFAULT 0,
  `points_awarded`      SMALLINT NOT NULL DEFAULT 0,
  `response_time_ms`    INT UNSIGNED NULL,
  `answered_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_answer_attempt_question` (`attempt_question_id`),
  KEY `ix_answers_attempt` (`attempt_id`),
  KEY `ix_answers_student` (`student_id`,`answered_at`),
  CONSTRAINT `fk_answers_aq`      FOREIGN KEY (`attempt_question_id`) REFERENCES `attempt_questions`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answers_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `student_attempts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answers_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Resultado consolidado por estudiante+nivel segun la politica del nivel.
-- Evita recalcular agregados pesados en cada consulta de calificaciones.
DROP TABLE IF EXISTS `level_results`;
CREATE TABLE `level_results` (
  `id`                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`         INT UNSIGNED NOT NULL,
  `level_id`           INT UNSIGNED NOT NULL,
  `best_attempt_id`    BIGINT UNSIGNED NULL,
  `score`              DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `max_score`          DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  `points_earned`      INT NOT NULL DEFAULT 0,
  `attempts_used`      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `completed`          TINYINT(1) NOT NULL DEFAULT 0,
  `first_completed_at` DATETIME NULL,
  `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_level_result` (`student_id`,`level_id`),
  KEY `ix_level_results_level` (`level_id`,`score`),
  CONSTRAINT `fk_lr_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`),
  CONSTRAINT `fk_lr_level`   FOREIGN KEY (`level_id`)   REFERENCES `levels`(`id`),
  CONSTRAINT `fk_lr_attempt` FOREIGN KEY (`best_attempt_id`) REFERENCES `student_attempts`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. GAMIFICACION: PUNTOS, TIENDA, CANJES
-- ---------------------------------------------------------------------

-- Libro mayor (ledger). El saldo SIEMPRE se puede reconstruir sumando
-- esta tabla. Nunca se actualiza ni se borra una fila historica.
DROP TABLE IF EXISTS `points_transactions`;
CREATE TABLE `points_transactions` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`       INT UNSIGNED NOT NULL,
  `amount`           INT NOT NULL,            -- positivo suma, negativo resta
  `source`           ENUM('quiz','manual','bonus','canje','ajuste','reverso') NOT NULL,
  `concept`          VARCHAR(180) NOT NULL,
  `reference_type`   VARCHAR(40) NULL,        -- attempt | redemption | manual
  `reference_id`     BIGINT UNSIGNED NULL,
  `balance_after`    INT NOT NULL DEFAULT 0,  -- saldo tras el movimiento
  `academic_period_id` SMALLINT UNSIGNED NULL,
  `created_by_user_id` INT UNSIGNED NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  -- Idempotencia: un mismo origen no puede acreditarse dos veces.
  UNIQUE KEY `uq_points_reference` (`source`,`reference_type`,`reference_id`),
  KEY `ix_points_student_date` (`student_id`,`created_at`),
  KEY `ix_points_period` (`academic_period_id`),
  CONSTRAINT `fk_points_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`),
  CONSTRAINT `fk_points_user`    FOREIGN KEY (`created_by_user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Saldo cacheado. Se actualiza dentro de la MISMA transaccion que el
-- movimiento; es un cache verificable, no la fuente de verdad.
DROP TABLE IF EXISTS `student_points_balance`;
CREATE TABLE `student_points_balance` (
  `student_id`     INT UNSIGNED NOT NULL,
  `balance`        INT NOT NULL DEFAULT 0,
  `lifetime_earned` INT NOT NULL DEFAULT 0,
  `lifetime_spent`  INT NOT NULL DEFAULT 0,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_id`),
  KEY `ix_balance_rank` (`balance`),
  CONSTRAINT `fk_balance_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `rewards`;
CREATE TABLE `rewards` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(120) NOT NULL,
  `description`     TEXT NULL,
  `image_path`      VARCHAR(255) NULL,
  `price_points`    INT UNSIGNED NOT NULL,
  `stock`           INT NOT NULL DEFAULT 0,
  `unlimited_stock` TINYINT(1) NOT NULL DEFAULT 0,
  `max_per_student` SMALLINT UNSIGNED NOT NULL DEFAULT 0,  -- 0 = sin limite
  `status`          ENUM('activo','inactivo','agotado','eliminado') NOT NULL DEFAULT 'activo',
  `created_by`      INT UNSIGNED NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_rewards_status` (`status`,`price_points`),
  CONSTRAINT `fk_rewards_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reward_redemptions`;
CREATE TABLE `reward_redemptions` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`      INT UNSIGNED NOT NULL,
  `reward_id`       INT UNSIGNED NOT NULL,
  `price_points`    INT UNSIGNED NOT NULL,      -- precio congelado
  `reward_name`     VARCHAR(120) NOT NULL,      -- snapshot del nombre
  `status`          ENUM('pendiente','aprobado','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  `idempotency_key` CHAR(64) NOT NULL,          -- evita doble canje por doble POST
  `notes`           VARCHAR(255) NULL,
  `requested_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at`    DATETIME NULL,
  `processed_by`    INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_redemption_idempotency` (`idempotency_key`),
  KEY `ix_redemptions_student` (`student_id`,`status`),
  KEY `ix_redemptions_status` (`status`,`requested_at`),
  CONSTRAINT `fk_redemption_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`),
  CONSTRAINT `fk_redemption_reward`  FOREIGN KEY (`reward_id`)  REFERENCES `rewards`(`id`),
  CONSTRAINT `fk_redemption_admin`   FOREIGN KEY (`processed_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preparado para gamificacion futura (insignias, logros, XP).
DROP TABLE IF EXISTS `badges`;
CREATE TABLE `badges` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(40) NOT NULL,
  `name`        VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NULL,
  `icon`        VARCHAR(60) NULL,
  `image_path`  VARCHAR(255) NULL,
  `rule_type`   VARCHAR(40) NULL,       -- niveles_completados, racha, puntaje
  `rule_value`  INT NULL,
  `status`      ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_badges_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `student_badges`;
CREATE TABLE `student_badges` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `badge_id`   SMALLINT UNSIGNED NOT NULL,
  `awarded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_badge` (`student_id`,`badge_id`),
  CONSTRAINT `fk_sb_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`),
  CONSTRAINT `fk_sb_badge`   FOREIGN KEY (`badge_id`)   REFERENCES `badges`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. SOPORTE: NOTIFICACIONES, AUDITORIA, CONFIGURACION
-- ---------------------------------------------------------------------

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `type`       VARCHAR(40) NOT NULL DEFAULT 'info',
  `icon`       VARCHAR(60) NULL,
  `title`      VARCHAR(120) NOT NULL,
  `message`    VARCHAR(400) NOT NULL,
  `url`        VARCHAR(255) NULL,
  `read_at`    DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_notifications_user` (`user_id`,`read_at`,`created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NULL,
  `role_code`   VARCHAR(20) NULL,
  `action`      VARCHAR(40) NOT NULL,     -- login, crear, editar, eliminar...
  `module`      VARCHAR(40) NOT NULL,     -- estudiantes, niveles, puntos...
  `entity_type` VARCHAR(40) NULL,
  `entity_id`   BIGINT UNSIGNED NULL,
  `description` VARCHAR(400) NULL,
  `meta`        TEXT NULL,                -- JSON con valores antes/despues
  `ip_address`  VARCHAR(45) NULL,
  `user_agent`  VARCHAR(255) NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_audit_user_date` (`user_id`,`created_at`),
  KEY `ix_audit_module` (`module`,`action`,`created_at`),
  KEY `ix_audit_entity` (`entity_type`,`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `setting_key`   VARCHAR(60) NOT NULL,
  `setting_value` TEXT NULL,
  `value_type`    ENUM('string','int','bool','json','color','file') NOT NULL DEFAULT 'string',
  `group_name`    VARCHAR(40) NOT NULL DEFAULT 'general',
  `label`         VARCHAR(120) NULL,
  `updated_by`    INT UNSIGNED NULL,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`),
  KEY `ix_settings_group` (`group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lotes de importacion masiva (trazabilidad de cada carga CSV).
DROP TABLE IF EXISTS `import_batches`;
CREATE TABLE `import_batches` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`         VARCHAR(30) NOT NULL DEFAULT 'estudiantes',
  `filename`     VARCHAR(180) NULL,
  `total_rows`   INT NOT NULL DEFAULT 0,
  `valid_rows`   INT NOT NULL DEFAULT 0,
  `imported_rows` INT NOT NULL DEFAULT 0,
  `duplicate_rows` INT NOT NULL DEFAULT 0,
  `rejected_rows`  INT NOT NULL DEFAULT 0,
  `error_report` MEDIUMTEXT NULL,          -- JSON con detalle de errores
  `status`       ENUM('previsualizado','confirmado','fallido') NOT NULL DEFAULT 'previsualizado',
  `created_by`   INT UNSIGNED NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_import_created` (`created_at`),
  CONSTRAINT `fk_import_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 7. VISTAS DE APOYO PARA REPORTES
-- ---------------------------------------------------------------------

CREATE OR REPLACE VIEW `v_student_directory` AS
SELECT s.id            AS student_id,
       u.id            AS user_id,
       u.cedula,
       u.first_name,
       u.last_name,
       CONCAT(u.last_name, ' ', u.first_name) AS full_name,
       s.alias,
       u.status,
       e.course_id,
       c.display_name  AS course_name,
       c.academic_year_id,
       COALESCE(b.balance, 0) AS points_balance
FROM students s
INNER JOIN users u ON u.id = s.user_id
LEFT JOIN student_enrollments e ON e.student_id = s.id AND e.status = 'activo'
LEFT JOIN courses c ON c.id = e.course_id
LEFT JOIN student_points_balance b ON b.student_id = s.id;

CREATE OR REPLACE VIEW `v_question_stats` AS
SELECT aq.question_id,
       COUNT(*)                                        AS times_answered,
       SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) AS correct_answers,
       ROUND(100 * SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) / COUNT(*), 2) AS success_rate
FROM attempt_questions aq
INNER JOIN student_answers sa ON sa.attempt_question_id = aq.id
GROUP BY aq.question_id;
