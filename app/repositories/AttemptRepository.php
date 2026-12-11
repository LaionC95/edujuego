<?php
/**
 * Intentos, snapshots de preguntas y respuestas.
 * Toda la integridad academica se apoya en estas tres tablas.
 */
namespace App\Repositories;

use App\Core\Database;

class AttemptRepository
{
    public function find($attemptId)
    {
        return Database::selectOne('SELECT * FROM student_attempts WHERE id = ? LIMIT 1', array((int) $attemptId));
    }

    /** Bloquea la fila del intento dentro de una transaccion (anti doble POST). */
    public function findForUpdate($attemptId)
    {
        return Database::selectOne('SELECT * FROM student_attempts WHERE id = ? FOR UPDATE', array((int) $attemptId));
    }

    public function findOwned($attemptId, $studentId)
    {
        return Database::selectOne(
            'SELECT * FROM student_attempts WHERE id = ? AND student_id = ? LIMIT 1',
            array((int) $attemptId, (int) $studentId)
        );
    }

    public function findDetailed($attemptId)
    {
        return Database::selectOne(
            'SELECT sa.*, l.name AS level_name, l.show_explanations, l.subject_card_id,
                    sc.name AS card_name, s.name AS subject_name, c.display_name AS course_name,
                    u.first_name, u.last_name
             FROM student_attempts sa
             INNER JOIN levels l ON l.id = sa.level_id
             INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             INNER JOIN subjects s ON s.id = ta.subject_id
             INNER JOIN courses c ON c.id = ta.course_id
             INNER JOIN students st ON st.id = sa.student_id
             INNER JOIN users u ON u.id = st.user_id
             WHERE sa.id = ? LIMIT 1',
            array((int) $attemptId)
        );
    }

    public function inProgressFor($studentId, $levelId)
    {
        return Database::selectOne(
            'SELECT * FROM student_attempts
             WHERE student_id = ? AND level_id = ? AND status = "en_progreso"
             ORDER BY id DESC LIMIT 1',
            array((int) $studentId, (int) $levelId)
        );
    }

    public function countFinished($studentId, $levelId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM student_attempts
             WHERE student_id = ? AND level_id = ? AND status IN ("completado","expirado")',
            array((int) $studentId, (int) $levelId),
            0
        );
    }

    public function nextAttemptNumber($studentId, $levelId)
    {
        return 1 + (int) Database::scalar(
            'SELECT COALESCE(MAX(attempt_number),0) FROM student_attempts WHERE student_id = ? AND level_id = ?',
            array((int) $studentId, (int) $levelId),
            0
        );
    }

    public function create(array $data)
    {
        Database::execute(
            'INSERT INTO student_attempts
             (student_id, level_id, attempt_number, course_id, academic_period_id, subject_id,
              started_at, expires_at, time_limit_seconds, status, total_questions, max_score, ip_address)
             VALUES (?,?,?,?,?,?,?,?,?,"en_progreso",?,?,?)',
            array(
                (int) $data['student_id'], (int) $data['level_id'], (int) $data['attempt_number'],
                $data['course_id'], $data['academic_period_id'], $data['subject_id'],
                $data['started_at'], $data['expires_at'], (int) $data['time_limit_seconds'],
                (int) $data['total_questions'], $data['max_score'], $data['ip_address']
            )
        );
        return Database::lastInsertId();
    }

    /** Guarda el snapshot inmutable de una pregunta dentro del intento. */
    public function addSnapshot($attemptId, array $snapshot)
    {
        Database::execute(
            'INSERT INTO attempt_questions
             (attempt_id, question_id, question_version, position, snapshot_statement, snapshot_options,
              snapshot_correct, snapshot_explanation, snapshot_image_path, snapshot_points, snapshot_type_code)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            array(
                (int) $attemptId, (int) $snapshot['question_id'], (int) $snapshot['question_version'],
                (int) $snapshot['position'], $snapshot['statement'], $snapshot['options'],
                $snapshot['correct'], $snapshot['explanation'], $snapshot['image_path'],
                (int) $snapshot['points'], $snapshot['type_code']
            )
        );
        return Database::lastInsertId();
    }

    public function snapshots($attemptId)
    {
        return Database::select(
            'SELECT * FROM attempt_questions WHERE attempt_id = ? ORDER BY position',
            array((int) $attemptId)
        );
    }

    public function snapshotAt($attemptId, $position)
    {
        return Database::selectOne(
            'SELECT * FROM attempt_questions WHERE attempt_id = ? AND position = ? LIMIT 1',
            array((int) $attemptId, (int) $position)
        );
    }

    public function answers($attemptId)
    {
        return Database::select(
            'SELECT sa.*, aq.position, aq.snapshot_statement, aq.snapshot_options,
                    aq.snapshot_explanation, aq.snapshot_points, aq.snapshot_image_path
             FROM student_answers sa
             INNER JOIN attempt_questions aq ON aq.id = sa.attempt_question_id
             WHERE sa.attempt_id = ?
             ORDER BY aq.position',
            array((int) $attemptId)
        );
    }

    public function answeredPositions($attemptId)
    {
        return Database::select(
            'SELECT aq.position, sa.selected_value, sa.is_correct
             FROM student_answers sa
             INNER JOIN attempt_questions aq ON aq.id = sa.attempt_question_id
             WHERE sa.attempt_id = ?',
            array((int) $attemptId)
        );
    }

    public function countAnswered($attemptId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM student_answers WHERE attempt_id = ?',
            array((int) $attemptId),
            0
        );
    }

    /**
     * Registra una respuesta. INSERT IGNORE + UNIQUE(attempt_question_id)
     * hace imposible responder dos veces la misma pregunta.
     * @return bool true si la respuesta se registro; false si ya existia.
     */
    public function saveAnswer($attemptQuestionId, $attemptId, $studentId, $selected, $correct, $isCorrect, $points, $responseMs)
    {
        $rows = Database::execute(
            'INSERT IGNORE INTO student_answers
             (attempt_question_id, attempt_id, student_id, selected_value, correct_value, is_correct, points_awarded, response_time_ms)
             VALUES (?,?,?,?,?,?,?,?)',
            array(
                (int) $attemptQuestionId, (int) $attemptId, (int) $studentId,
                $selected, $correct, $isCorrect ? 1 : 0, (int) $points,
                $responseMs !== null ? (int) $responseMs : null
            )
        );
        return $rows > 0;
    }

    public function finalize($attemptId, array $data)
    {
        return Database::execute(
            'UPDATE student_attempts
             SET status = ?, finished_at = ?, time_used_seconds = ?, correct_count = ?, incorrect_count = ?,
                 unanswered_count = ?, score = ?, points_earned = ?
             WHERE id = ? AND status = "en_progreso"',
            array(
                $data['status'], $data['finished_at'], (int) $data['time_used_seconds'],
                (int) $data['correct_count'], (int) $data['incorrect_count'], (int) $data['unanswered_count'],
                $data['score'], (int) $data['points_earned'], (int) $attemptId
            )
        );
    }

    public function markPointsCredited($attemptId)
    {
        return Database::execute(
            'UPDATE student_attempts SET points_credited = 1 WHERE id = ? AND points_credited = 0',
            array((int) $attemptId)
        );
    }

    /** Intentos vencidos que siguen abiertos (cierre perezoso o por tarea). */
    public function expiredOpenAttempts($limit = 100)
    {
        return Database::select(
            'SELECT * FROM student_attempts WHERE status = "en_progreso" AND expires_at < NOW() LIMIT ' . (int) $limit
        );
    }

    // ------------------------ Resultado consolidado -------------------

    public function upsertLevelResult($studentId, $levelId, array $data)
    {
        return Database::execute(
            'INSERT INTO level_results
             (student_id, level_id, best_attempt_id, score, max_score, points_earned, attempts_used, completed, first_completed_at)
             VALUES (?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
               best_attempt_id = VALUES(best_attempt_id),
               score           = VALUES(score),
               max_score       = VALUES(max_score),
               points_earned   = VALUES(points_earned),
               attempts_used   = VALUES(attempts_used),
               completed       = VALUES(completed),
               first_completed_at = COALESCE(first_completed_at, VALUES(first_completed_at))',
            array(
                (int) $studentId, (int) $levelId, $data['best_attempt_id'], $data['score'], $data['max_score'],
                (int) $data['points_earned'], (int) $data['attempts_used'], (int) $data['completed'],
                $data['first_completed_at']
            )
        );
    }

    public function levelResult($studentId, $levelId)
    {
        return Database::selectOne(
            'SELECT * FROM level_results WHERE student_id = ? AND level_id = ? LIMIT 1',
            array((int) $studentId, (int) $levelId)
        );
    }

    /** Todos los intentos finalizados de un estudiante en un nivel. */
    public function finishedAttempts($studentId, $levelId)
    {
        return Database::select(
            'SELECT * FROM student_attempts
             WHERE student_id = ? AND level_id = ? AND status IN ("completado","expirado")
             ORDER BY attempt_number',
            array((int) $studentId, (int) $levelId)
        );
    }

    public function historyForStudent($studentId, $limit = 20)
    {
        return Database::select(
            'SELECT sa.id, sa.score, sa.max_score, sa.points_earned, sa.status, sa.finished_at,
                    sa.correct_count, sa.total_questions, l.name AS level_name, s.name AS subject_name
             FROM student_attempts sa
             INNER JOIN levels l ON l.id = sa.level_id
             LEFT JOIN subjects s ON s.id = sa.subject_id
             WHERE sa.student_id = ? AND sa.status IN ("completado","expirado")
             ORDER BY sa.finished_at DESC
             LIMIT ' . (int) $limit,
            array((int) $studentId)
        );
    }

    /** Panel de calificaciones con filtros y paginacion. */
    public function gradesPanel(array $filters, $limit, $offset)
    {
        $where = array('sa.status IN ("completado","expirado")');
        $params = array();

        if (!empty($filters['teacher_id'])) {
            $where[] = 'ta.teacher_id = ?';
            $params[] = (int) $filters['teacher_id'];
        }
        if (!empty($filters['course_id'])) {
            $where[] = 'sa.course_id = ?';
            $params[] = (int) $filters['course_id'];
        }
        if (!empty($filters['level_id'])) {
            $where[] = 'sa.level_id = ?';
            $params[] = (int) $filters['level_id'];
        }
        if (!empty($filters['subject_id'])) {
            $where[] = 'sa.subject_id = ?';
            $params[] = (int) $filters['subject_id'];
        }
        if (!empty($filters['period_id'])) {
            $where[] = 'sa.academic_period_id = ?';
            $params[] = (int) $filters['period_id'];
        }
        if (!empty($filters['student_search'])) {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ?)';
            $term = '%' . $filters['student_search'] . '%';
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'sa.finished_at >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'sa.finished_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $from = 'FROM student_attempts sa
                 INNER JOIN levels l ON l.id = sa.level_id
                 INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
                 INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
                 INNER JOIN students st ON st.id = sa.student_id
                 INNER JOIN users u ON u.id = st.user_id
                 LEFT JOIN courses c ON c.id = sa.course_id
                 LEFT JOIN subjects s ON s.id = sa.subject_id';

        $sort = isset($filters['sort']) ? $filters['sort'] : 'finished_at';
        $allowedSorts = array('finished_at' => 'sa.finished_at', 'score' => 'sa.score',
                              'points' => 'sa.points_earned', 'student' => 'u.last_name');
        $sortColumn = isset($allowedSorts[$sort]) ? $allowedSorts[$sort] : 'sa.finished_at';
        $direction = (isset($filters['dir']) && strtolower($filters['dir']) === 'asc') ? 'ASC' : 'DESC';

        $rows = Database::select(
            'SELECT sa.id, sa.attempt_number, sa.score, sa.max_score, sa.points_earned, sa.status,
                    sa.correct_count, sa.incorrect_count, sa.unanswered_count, sa.total_questions,
                    sa.time_used_seconds, sa.finished_at,
                    u.first_name, u.last_name, c.display_name AS course_name,
                    s.name AS subject_name, l.name AS level_name
             ' . $from . ' ' . $whereSql . '
             ORDER BY ' . $sortColumn . ' ' . $direction . '
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );

        $total = (int) Database::scalar('SELECT COUNT(*) ' . $from . ' ' . $whereSql, $params, 0);

        return array('rows' => $rows, 'total' => $total);
    }
}
