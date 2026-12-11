<?php
/**
 * Acceso a datos de NPCs y misiones.
 *
 * Sobre las tablas academicas SOLO LEE. La nota, los intentos y los
 * puntos siguen siendo responsabilidad exclusiva del motor existente.
 */
namespace App\Repositories;

use App\Core\Database;

class QuestRepository
{
    // ------------------------------- NPCs -----------------------------

    public function npcs()
    {
        return Database::select(
            'SELECT id, code, name, role_label, zone_code, pos_x, pos_y, pos_z, rot_y,
                    type, color_shirt, color_skin, greeting, idle_line
             FROM world_npcs WHERE status = "activo" ORDER BY sort_order, id'
        );
    }

    public function findNpc($npcId)
    {
        return Database::selectOne(
            'SELECT * FROM world_npcs WHERE id = ? AND status = "activo" LIMIT 1',
            array((int) $npcId)
        );
    }

    // ----------------------------- Misiones ---------------------------

    /**
     * Misiones visibles para un estudiante, con su estado ya resuelto.
     *
     * Una sola consulta: el estado se deriva de level_results (motor
     * academico) y de world_quest_states (capa del mundo). Sin esto
     * harian falta varias consultas por mision.
     */
    public function forStudent($studentId)
    {
        return Database::select(
            'SELECT q.id, q.code, q.title, q.summary, q.description, q.type, q.difficulty,
                    q.bonus_points, q.badge_code, q.min_score, q.zone_code,
                    q.level_id, q.npc_id, q.requires_quest_id, q.starts_at, q.ends_at,
                    n.name AS npc_name, n.role_label AS npc_role, n.zone_code AS npc_zone,
                    l.name AS level_name, l.question_count, l.time_limit_seconds,
                    l.max_score AS level_max_score, l.attempts_allowed,
                    s.name AS subject_name,
                    st.status AS quest_status, st.accepted_at, st.completed_at, st.reward_granted,
                    lr.score AS best_score, lr.max_score AS best_max_score,
                    lr.completed AS level_completed, lr.attempts_used, lr.best_attempt_id,
                    -- Estado de la mision requerida, para el desbloqueo
                    (SELECT s2.status FROM world_quest_states s2
                      WHERE s2.quest_id = q.requires_quest_id AND s2.student_id = ?) AS required_status
             FROM world_quests q
             LEFT JOIN world_npcs n ON n.id = q.npc_id
             LEFT JOIN levels l     ON l.id = q.level_id
             LEFT JOIN subject_cards sc ON sc.id = l.subject_card_id
             LEFT JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             LEFT JOIN subjects s   ON s.id = ta.subject_id
             LEFT JOIN world_quest_states st ON st.quest_id = q.id AND st.student_id = ?
             LEFT JOIN level_results lr ON lr.level_id = q.level_id AND lr.student_id = ?
             WHERE q.status = "activo"
               AND (q.starts_at IS NULL OR q.starts_at <= NOW())
               AND (q.ends_at   IS NULL OR q.ends_at   >= NOW())
               -- Solo misiones que el estudiante PUEDE jugar.
               --
               -- Estas son exactamente las mismas condiciones que aplica
               -- el motor academico al abrir un nivel. Sin este filtro,
               -- el mundo ofrecia misiones sobre niveles de otros cursos
               -- y la evaluacion las rechazaba con un 403 al entrar:
               -- una mision que no se puede jugar no deberia ni
               -- aparecer.
               AND (q.level_id IS NULL OR EXISTS (
                     SELECT 1
                     FROM levels l2
                     INNER JOIN subject_cards sc2 ON sc2.id = l2.subject_card_id AND sc2.status = "activo"
                     INNER JOIN teacher_assignments ta2 ON ta2.id = sc2.teacher_assignment_id AND ta2.status = "activo"
                     INNER JOIN academic_periods p2 ON p2.id = ta2.academic_period_id AND p2.status = "activo"
                     INNER JOIN academic_years y2 ON y2.id = p2.academic_year_id AND y2.is_current = 1
                     INNER JOIN subjects s2 ON s2.id = ta2.subject_id AND s2.status = "activo"
                     INNER JOIN student_enrollments e2 ON e2.course_id = ta2.course_id
                          AND e2.student_id = ? AND e2.status = "activo"
                     WHERE l2.id = q.level_id AND l2.status IN ("publicado","activo")
               ))
             ORDER BY q.sort_order, q.id',
            array((int) $studentId, (int) $studentId, (int) $studentId, (int) $studentId)
        );
    }

    public function findQuest($questId)
    {
        return Database::selectOne(
            'SELECT q.*, l.name AS level_name, l.subject_card_id, l.status AS level_status
             FROM world_quests q
             LEFT JOIN levels l ON l.id = q.level_id
             WHERE q.id = ? AND q.status = "activo" LIMIT 1',
            array((int) $questId)
        );
    }

    // ------------------------------ Estado ----------------------------

    public function state($studentId, $questId)
    {
        return Database::selectOne(
            'SELECT * FROM world_quest_states WHERE student_id = ? AND quest_id = ? LIMIT 1',
            array((int) $studentId, (int) $questId)
        );
    }

    public function accept($studentId, $questId)
    {
        Database::execute(
            'INSERT INTO world_quest_states (student_id, quest_id, status)
             VALUES (?,?,"aceptada")
             ON DUPLICATE KEY UPDATE accepted_at = accepted_at',
            array((int) $studentId, (int) $questId)
        );
    }

    public function markCompleted($studentId, $questId, $attemptId, $rewardGranted)
    {
        Database::execute(
            'UPDATE world_quest_states
             SET status = "completada", completed_at = COALESCE(completed_at, NOW()),
                 attempt_id = ?, reward_granted = ?
             WHERE student_id = ? AND quest_id = ?',
            array($attemptId ? (int) $attemptId : null, $rewardGranted ? 1 : 0,
                  (int) $studentId, (int) $questId)
        );
    }

    public function markFailed($studentId, $questId)
    {
        Database::execute(
            'UPDATE world_quest_states SET status = "no_superada"
             WHERE student_id = ? AND quest_id = ? AND status <> "completada"',
            array((int) $studentId, (int) $questId)
        );
    }

    public function completedCount($studentId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM world_quest_states
             WHERE student_id = ? AND status = "completada"',
            array((int) $studentId), 0
        );
    }

    // ---------------------- Lectura del motor academico ---------------

    /**
     * Resultado vigente del nivel, tal y como lo dejo el motor
     * academico. El mundo NO recalcula nada.
     */
    public function levelResult($studentId, $levelId)
    {
        return Database::selectOne(
            'SELECT lr.*, l.name AS level_name, l.max_score AS level_max_score
             FROM level_results lr
             INNER JOIN levels l ON l.id = lr.level_id
             WHERE lr.student_id = ? AND lr.level_id = ? LIMIT 1',
            array((int) $studentId, (int) $levelId)
        );
    }

    /** ¿Tiene un intento abierto ahora mismo? */
    public function attemptInProgress($studentId, $levelId)
    {
        return Database::selectOne(
            'SELECT id, expires_at FROM student_attempts
             WHERE student_id = ? AND level_id = ? AND status = "en_progreso"
             ORDER BY id DESC LIMIT 1',
            array((int) $studentId, (int) $levelId)
        );
    }

    // =================================================================
    // ADMINISTRACION (panel docente)
    //
    // La propiedad de una mision se DERIVA de la propiedad de su nivel:
    // teacher_assignments.teacher_id. Es la misma regla que ya usa el
    // resto del area docente, no un sistema de permisos paralelo.
    // =================================================================

    /** Misiones sobre niveles del distributivo del docente. */
    public function forTeacher($teacherId, $isSupervisor = false)
    {
        $where = $isSupervisor ? '1=1' : 'ta.teacher_id = ?';
        $params = $isSupervisor ? array() : array((int) $teacherId);

        return Database::select(
            'SELECT q.*, l.name AS level_name, l.question_count, l.max_score AS level_max_score,
                    l.time_limit_seconds, l.status AS level_status,
                    s.name AS subject_name, c.display_name AS course_name,
                    ta.teacher_id, n.name AS npc_name, n.zone_code AS npc_zone,
                    b.name AS badge_name,
                    (SELECT COUNT(*) FROM world_quest_states st WHERE st.quest_id = q.id) AS taken,
                    (SELECT COUNT(*) FROM world_quest_states st
                      WHERE st.quest_id = q.id AND st.status = "completada") AS completed,
                    req.title AS requires_title
             FROM world_quests q
             INNER JOIN levels l ON l.id = q.level_id
             INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             LEFT  JOIN subjects s ON s.id = ta.subject_id
             LEFT  JOIN courses c ON c.id = ta.course_id
             LEFT  JOIN world_npcs n ON n.id = q.npc_id
             LEFT  JOIN badges b ON b.code = q.badge_code
             LEFT  JOIN world_quests req ON req.id = q.requires_quest_id
             WHERE ' . $where . '
             ORDER BY q.sort_order, q.id',
            $params
        );
    }

    /**
     * Una mision con el docente propietario resuelto.
     * Devuelve teacher_id para que el servicio compruebe permisos.
     */
    public function findForAdmin($questId)
    {
        return Database::selectOne(
            'SELECT q.*, l.name AS level_name, l.max_score AS level_max_score,
                    l.question_count, l.status AS level_status,
                    ta.teacher_id, s.name AS subject_name, c.display_name AS course_name
             FROM world_quests q
             LEFT JOIN levels l ON l.id = q.level_id
             LEFT JOIN subject_cards sc ON sc.id = l.subject_card_id
             LEFT JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             LEFT JOIN subjects s ON s.id = ta.subject_id
             LEFT JOIN courses c ON c.id = ta.course_id
             WHERE q.id = ? LIMIT 1',
            array((int) $questId)
        );
    }

    /**
     * Niveles que el docente puede convertir en mision.
     * Marca cuales ya tienen una para no ofrecer duplicados a ciegas.
     */
    public function levelsForTeacher($teacherId, $isSupervisor = false)
    {
        $where = $isSupervisor ? '1=1' : 'ta.teacher_id = ?';
        $params = $isSupervisor ? array() : array((int) $teacherId);

        return Database::select(
            'SELECT l.id, l.name, l.question_count, l.time_limit_seconds, l.max_score,
                    l.status, l.is_tutorial,
                    sc.name AS card_name, s.name AS subject_name, c.display_name AS course_name,
                    p.name AS period_name,
                    (SELECT COUNT(*) FROM level_questions lq WHERE lq.level_id = l.id) AS pool_size,
                    (SELECT COUNT(*) FROM world_quests q2 WHERE q2.level_id = l.id) AS quest_count
             FROM levels l
             INNER JOIN subject_cards sc ON sc.id = l.subject_card_id AND sc.status <> "eliminado"
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             LEFT  JOIN subjects s ON s.id = ta.subject_id
             LEFT  JOIN courses c ON c.id = ta.course_id
             LEFT  JOIN academic_periods p ON p.id = ta.academic_period_id
             WHERE ' . $where . ' AND l.status <> "eliminado"
             ORDER BY c.display_name, s.name, l.level_number, l.id',
            $params
        );
    }

    /** ¿Este nivel pertenece al distributivo del docente? */
    public function levelBelongsToTeacher($levelId, $teacherId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*)
             FROM levels l
             INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             WHERE l.id = ? AND ta.teacher_id = ?',
            array((int) $levelId, (int) $teacherId), 0
        ) > 0;
    }

    public function codeExists($code, $exceptId = null)
    {
        $sql = 'SELECT COUNT(*) FROM world_quests WHERE code = ?';
        $params = array($code);
        if ($exceptId) {
            $sql .= ' AND id <> ?';
            $params[] = (int) $exceptId;
        }
        return (int) Database::scalar($sql, $params, 0) > 0;
    }

    public function insertQuest(array $data)
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        Database::execute(
            'INSERT INTO world_quests (`' . implode('`,`', $columns) . '`) VALUES ('
            . implode(',', $placeholders) . ')',
            array_values($data)
        );
        return Database::lastInsertId();
    }

    public function updateQuest($questId, array $data)
    {
        $sets = array();
        foreach (array_keys($data) as $column) {
            $sets[] = '`' . $column . '` = ?';
        }
        $params = array_values($data);
        $params[] = (int) $questId;

        Database::execute(
            'UPDATE world_quests SET ' . implode(', ', $sets) . ' WHERE id = ?',
            $params
        );
    }

    public function setStatus($questId, $status)
    {
        Database::execute('UPDATE world_quests SET status = ? WHERE id = ?',
            array($status, (int) $questId));
    }

    /** Candidatas para el encadenamiento, sin la propia mision. */
    public function chainCandidates($teacherId, $exceptId = null, $isSupervisor = false)
    {
        $where = $isSupervisor ? '1=1' : 'ta.teacher_id = ?';
        $params = $isSupervisor ? array() : array((int) $teacherId);

        if ($exceptId) {
            $where .= ' AND q.id <> ?';
            $params[] = (int) $exceptId;
        }

        return Database::select(
            'SELECT q.id, q.title, q.status
             FROM world_quests q
             INNER JOIN levels l ON l.id = q.level_id
             INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             WHERE ' . $where . '
             ORDER BY q.sort_order, q.title',
            $params
        );
    }

    /** Un solo salto de la cadena. El servicio recorre el resto. */
    public function requiredQuestId($questId)
    {
        $value = Database::scalar(
            'SELECT requires_quest_id FROM world_quests WHERE id = ?',
            array((int) $questId), null
        );
        return $value === null ? null : (int) $value;
    }

    public function npcOptions()
    {
        return Database::select(
            'SELECT n.id, n.name, n.role_label, n.zone_code, z.name AS zone_name
             FROM world_npcs n
             LEFT JOIN world_zones z ON z.code = n.zone_code
             WHERE n.status = "activo" ORDER BY n.sort_order, n.id'
        );
    }

    public function badgeOptions()
    {
        return Database::select(
            'SELECT code, name, description, icon FROM badges
             WHERE status = "activo" ORDER BY name'
        );
    }

    /** ¿Cuantos estudiantes ya la tomaron? Avisa antes de desactivar. */
    public function questUsage($questId)
    {
        return Database::selectOne(
            'SELECT COUNT(*) AS taken,
                    SUM(CASE WHEN status = "completada" THEN 1 ELSE 0 END) AS completed
             FROM world_quest_states WHERE quest_id = ?',
            array((int) $questId)
        );
    }

    // ---------------------------- Insignias ---------------------------

    public function findBadge($code)
    {
        return Database::selectOne(
            'SELECT id, code, name, description, icon FROM badges
             WHERE code = ? AND status = "activo" LIMIT 1',
            array($code)
        );
    }

    public function hasBadge($studentId, $badgeId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM student_badges WHERE student_id = ? AND badge_id = ?',
            array((int) $studentId, (int) $badgeId), 0
        ) > 0;
    }

    /** INSERT IGNORE: otorgar dos veces la misma insignia es imposible. */
    public function awardBadge($studentId, $badgeId)
    {
        return Database::execute(
            'INSERT IGNORE INTO student_badges (student_id, badge_id, awarded_at)
             VALUES (?,?,NOW())',
            array((int) $studentId, (int) $badgeId)
        );
    }
}
