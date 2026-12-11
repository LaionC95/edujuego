-- =====================================================================
-- EduJuego World - Panel docente de misiones
--
-- Migracion NO destructiva: solo agrega una columna de trazabilidad.
-- Ninguna tabla se elimina, ningun dato se pierde, ningun tipo cambia.
--
--   mysql -u usuario_bd -p edujuego < database/world_quests_docente.sql
-- =====================================================================

SET NAMES utf8mb4;

-- Quien creo la mision. Es TRAZABILIDAD, no permisos.
--
-- La propiedad de una mision se deriva del nivel: si el nivel esta en el
-- distributivo del docente, la mision es suya. Guardar aqui el permiso
-- seria un segundo sistema de propiedad que podria contradecir al
-- primero cuando el administrador reasigna un distributivo.
ALTER TABLE `world_quests`
  ADD COLUMN IF NOT EXISTS `created_by` INT UNSIGNED NULL DEFAULT NULL
  COMMENT 'Usuario que creo la mision (trazabilidad)' AFTER `status`;

-- Indice para el listado del panel docente.
ALTER TABLE `world_quests`
  ADD INDEX IF NOT EXISTS `ix_world_quest_created_by` (`created_by`);

-- Comprobacion
SELECT COUNT(*) AS misiones_existentes FROM world_quests;
