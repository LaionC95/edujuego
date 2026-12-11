-- =====================================================================
-- EduJuego World - Generar misiones desde los niveles publicados
--
-- Convierte cada nivel publicado en una mision. Es lo que hace que un
-- estudiante vea misiones DE SUS PROPIAS MATERIAS: el mundo filtra
-- despues por matricula, distributivo y periodo, igual que el motor
-- academico.
--
-- Se puede ejecutar tantas veces como haga falta: solo crea misiones
-- para los niveles que aun no tienen una.
--
--   mysql -u usuario_bd -p edujuego < database/world_quests_auto.sql
-- =====================================================================

SET NAMES utf8mb4;

SET @npc_ejemplo  = (SELECT id FROM world_npcs WHERE code = 'ejemplo');
SET @npc_mision = (SELECT id FROM world_npcs WHERE code = 'mision');
SET @npc_biblio = (SELECT id FROM world_npcs WHERE code = 'biblio');
SET @npc_labo   = (SELECT id FROM world_npcs WHERE code = 'labo');

-- ---------------------------------------------------------------------
-- Una mision por nivel publicado
-- ---------------------------------------------------------------------
--
-- El NPC se reparte por afinidad con la materia, para que el campus
-- tenga sentido: las ciencias en el laboratorio, lengua en la
-- biblioteca, el resto en la zona de misiones.

INSERT INTO `world_quests`
  (`code`, `title`, `summary`, `description`, `npc_id`, `zone_code`, `level_id`,
   `type`, `difficulty`, `bonus_points`, `sort_order`, `status`)
SELECT
  CONCAT('nivel_', l.id),
  CONCAT('Desafio: ', l.name),
  CONCAT('Tengo un reto de ', COALESCE(s.name, 'clase'), ' para ti. Te animas?'),
  COALESCE(
    NULLIF(l.description, ''),
    CONCAT('Demuestra lo que has aprendido en ', COALESCE(s.name, 'clase'),
           ' resolviendo "', l.name, '".')
  ),
  CASE
    WHEN s.name REGEXP 'Cien|Fisi|Quimi|Biolo|Natura' THEN @npc_labo
    WHEN s.name REGEXP 'Lengu|Liter|Lectu'            THEN @npc_biblio
    WHEN l.is_tutorial = 1                            THEN @npc_ejemplo
    ELSE @npc_mision
  END,
  CASE
    WHEN s.name REGEXP 'Cien|Fisi|Quimi|Biolo|Natura' THEN 'laboratorio'
    WHEN s.name REGEXP 'Lengu|Liter|Lectu'            THEN 'biblioteca'
    WHEN l.is_tutorial = 1                            THEN 'plaza'
    ELSE 'misiones'
  END,
  l.id,
  CASE WHEN l.is_tutorial = 1 THEN 'secundaria' ELSE 'principal' END,
  CASE
    WHEN l.question_count <= 5  THEN 'facil'
    WHEN l.question_count >= 15 THEN 'dificil'
    ELSE 'media'
  END,
  -- Bono proporcional al tamano del nivel, con tope razonable.
  LEAST(100, GREATEST(20, l.question_count * 5)),
  l.level_number,
  'activo'
FROM `levels` l
INNER JOIN `subject_cards` sc ON sc.id = l.subject_card_id AND sc.status = 'activo'
INNER JOIN `teacher_assignments` ta ON ta.id = sc.teacher_assignment_id AND ta.status = 'activo'
LEFT  JOIN `subjects` s ON s.id = ta.subject_id
LEFT  JOIN `world_quests` q ON q.level_id = l.id
WHERE l.status IN ('publicado', 'activo')
  AND q.id IS NULL          -- solo niveles que aun no tienen mision
ORDER BY l.id;

-- ---------------------------------------------------------------------
-- Insignia para la primera mision completada
-- ---------------------------------------------------------------------
-- Se asigna a la mision de menor orden, para que la primera que alguien
-- complete la otorgue.

UPDATE `world_quests`
SET `badge_code` = 'primera_mision'
WHERE `badge_code` IS NULL
ORDER BY `sort_order`, `id`
LIMIT 1;

-- ---------------------------------------------------------------------
-- COMPROBACION
-- ---------------------------------------------------------------------
-- Muestra que misiones existen y a que curso pertenecen. Un estudiante
-- solo vera las de los cursos donde este matriculado.

SELECT
  q.code,
  q.title,
  n.name       AS npc,
  q.zone_code  AS zona,
  s.name       AS materia,
  c.display_name AS curso,
  p.name       AS periodo,
  l.status     AS estado_nivel,
  q.bonus_points AS bono
FROM world_quests q
LEFT JOIN world_npcs n ON n.id = q.npc_id
LEFT JOIN levels l ON l.id = q.level_id
LEFT JOIN subject_cards sc ON sc.id = l.subject_card_id
LEFT JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
LEFT JOIN subjects s ON s.id = ta.subject_id
LEFT JOIN courses c ON c.id = ta.course_id
LEFT JOIN academic_periods p ON p.id = ta.academic_period_id
ORDER BY q.sort_order, q.id;

-- ---------------------------------------------------------------------
-- ¿Que vera un estudiante concreto?
-- ---------------------------------------------------------------------
-- Cambiar la cedula y ejecutar para comprobar antes de entrar al mundo.

SET @cedula = 'CAMBIAR_CLAVE';

SELECT
  q.title AS mision,
  c.display_name AS curso,
  s.name AS materia,
  l.name AS nivel
FROM world_quests q
INNER JOIN levels l ON l.id = q.level_id AND l.status IN ('publicado','activo')
INNER JOIN subject_cards sc ON sc.id = l.subject_card_id AND sc.status = 'activo'
INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id AND ta.status = 'activo'
INNER JOIN academic_periods p ON p.id = ta.academic_period_id AND p.status = 'activo'
INNER JOIN academic_years y ON y.id = p.academic_year_id AND y.is_current = 1
INNER JOIN subjects s ON s.id = ta.subject_id AND s.status = 'activo'
INNER JOIN courses c ON c.id = ta.course_id
INNER JOIN student_enrollments e ON e.course_id = ta.course_id AND e.status = 'activo'
INNER JOIN students st ON st.id = e.student_id
INNER JOIN users u ON u.id = st.user_id AND u.cedula = @cedula
WHERE q.status = 'activo'
ORDER BY q.sort_order;

-- Si esta ultima consulta no devuelve filas, ese estudiante no vera
-- ninguna mision. Revisar en este orden:
--   1. Tiene matricula activa en algun curso?
--   2. Ese curso tiene distributivo activo?
--   3. El periodo de ese distributivo esta en estado 'activo'?
--   4. El anio lectivo de ese periodo esta marcado como vigente?
--   5. La cartilla esta activa y el nivel publicado?
