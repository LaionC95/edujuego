<?php
namespace App\Repositories;

use App\Core\Database;

class LevelRepository extends BaseRepository
{
    protected $table = 'levels';

    public function forCard($cardId, $onlyPublished = false)
    {
        $sql = 'SELECT l.*,
                       (SELECT COUNT(*) FROM level_questions lq WHERE lq.level_id = l.id) AS pool_size
                FROM levels l
                WHERE l.subject_card_id = ? AND l.status <> "eliminado"';
        if ($onlyPublished) {
            $sql .= ' AND l.status IN ("publicado","activo")';
        }
        $sql .= ' ORDER BY l.sort_order, l.level_number';
        return Database::select($sql, array((int) $cardId));
    }

    public function findDetailed($levelId)
    {
        return Database::selectOne(
            'SELECT l.*, sc.name AS card_name, sc.teacher_assignment_id, ta.teacher_id, ta.course_id,
                    ta.subject_id, ta.academic_period_id, s.name AS subject_name, s.color AS subject_color,
                    c.display_name AS course_name
             FROM levels l
             INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             INNER JOIN subjects s ON s.id = ta.subject_id
             INNER JOIN courses c  ON c.id = ta.course_id
             WHERE l.id = ? LIMIT 1',
            array((int) $levelId)
        );
    }

    public function forTeacher($teacherId, $cardId = null)
    {
        $sql = 'SELECT l.*, sc.name AS card_name, s.name AS subject_name, c.display_name AS course_name,
                       (SELECT COUNT(*) FROM level_questions lq WHERE lq.level_id = l.id) AS pool_size,
                       (SELECT COUNT(*) FROM student_attempts sa WHERE sa.level_id = l.id) AS attempts
                FROM levels l
                INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
                INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
                INNER JOIN subjects s ON s.id = ta.subject_id
                INNER JOIN courses c ON c.id = ta.course_id
                WHERE ta.teacher_id = ? AND l.status <> "eliminado"';
        $params = array((int) $teacherId);
        if ($cardId) {
            $sql .= ' AND l.subject_card_id = ?';
            $params[] = (int) $cardId;
        }
        $sql .= ' ORDER BY c.sort_order, sc.sort_order, l.sort_order';
        return Database::select($sql, $params);
    }

    /** Niveles de una cartilla con el estado del estudiante (bloqueo, resultado). */
    public function forStudent($cardId, $studentId)
    {
        return Database::select(
            'SELECT l.id, l.name, l.description, l.intro_content, l.level_number, l.is_tutorial,
                    l.time_limit_seconds, l.question_count, l.max_score, l.attempts_allowed,
                    l.unlock_mode, l.min_score_to_unlock, l.requires_level_id, l.image_path,
                    l.background_path, l.closes_at, l.status, l.sort_order,
                    lr.score, lr.points_earned, lr.completed, lr.attempts_used,
                    (SELECT COUNT(*) FROM student_attempts sa
                      WHERE sa.level_id = l.id AND sa.student_id = ?
                        AND sa.status IN ("completado","expirado")) AS attempts_done,
                    (SELECT sa2.id FROM student_attempts sa2
                      WHERE sa2.level_id = l.id AND sa2.student_id = ? AND sa2.status = "en_progreso"
                      ORDER BY sa2.id DESC LIMIT 1) AS attempt_in_progress
             FROM levels l
             LEFT JOIN level_results lr ON lr.level_id = l.id AND lr.student_id = ?
             WHERE l.subject_card_id = ? AND l.status IN ("publicado","activo")
             ORDER BY l.sort_order, l.level_number',
            array((int) $studentId, (int) $studentId, (int) $studentId, (int) $cardId)
        );
    }

    public function maxSortOrder($cardId)
    {
        return (int) Database::scalar(
            'SELECT COALESCE(MAX(sort_order),0) FROM levels WHERE subject_card_id = ?',
            array((int) $cardId),
            0
        );
    }

    // ------------------- Preguntas asignadas al nivel ------------------

    public function poolQuestions($levelId)
    {
        return Database::select(
            'SELECT lq.id AS link_id, lq.sort_order, lq.points_override,
                    q.id, q.statement, q.difficulty, q.points, q.status, q.image_path,
                    qc.name AS category_name
             FROM level_questions lq
             INNER JOIN questions q ON q.id = lq.question_id
             LEFT JOIN question_categories qc ON qc.id = q.category_id
             WHERE lq.level_id = ?
             ORDER BY lq.sort_order, lq.id',
            array((int) $levelId)
        );
    }

    public function poolCount($levelId, $onlyActive = true)
    {
        $sql = 'SELECT COUNT(*) FROM level_questions lq INNER JOIN questions q ON q.id = lq.question_id WHERE lq.level_id = ?';
        if ($onlyActive) {
            $sql .= ' AND q.status = "activo"';
        }
        return (int) Database::scalar($sql, array((int) $levelId), 0);
    }

    public function attachQuestion($levelId, $questionId, $sortOrder = 0)
    {
        return Database::execute(
            'INSERT IGNORE INTO level_questions (level_id, question_id, sort_order) VALUES (?,?,?)',
            array((int) $levelId, (int) $questionId, (int) $sortOrder)
        );
    }

    public function detachQuestion($levelId, $questionId)
    {
        return Database::execute(
            'DELETE FROM level_questions WHERE level_id = ? AND question_id = ?',
            array((int) $levelId, (int) $questionId)
        );
    }
}
