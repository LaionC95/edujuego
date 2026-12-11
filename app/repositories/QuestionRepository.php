<?php
/** Banco de preguntas independiente y reutilizable. */
namespace App\Repositories;

use App\Core\Database;

class QuestionRepository extends BaseRepository
{
    protected $table = 'questions';

    public function paginate(array $filters, $limit, $offset)
    {
        list($whereSql, $params) = $this->buildFilters($filters);

        $rows = Database::select(
            'SELECT q.id, q.statement, q.difficulty, q.points, q.status, q.image_path, q.created_at,
                    q.usage_count, s.name AS subject_name, qc.name AS category_name,
                    qt.name AS type_name, qt.code AS type_code,
                    CONCAT(u.first_name, " ", u.last_name) AS author_name,
                    (SELECT COUNT(*) FROM level_questions lq WHERE lq.question_id = q.id) AS used_in_levels
             FROM questions q
             INNER JOIN subjects s ON s.id = q.subject_id
             INNER JOIN question_types qt ON qt.id = q.question_type_id
             LEFT JOIN question_categories qc ON qc.id = q.category_id
             LEFT JOIN users u ON u.id = q.author_user_id
             ' . $whereSql . '
             ORDER BY q.id DESC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );

        $total = (int) Database::scalar(
            'SELECT COUNT(*) FROM questions q ' . $whereSql,
            $params,
            0
        );
        return array('rows' => $rows, 'total' => $total);
    }

    private function buildFilters(array $filters)
    {
        $where = array('q.status <> "eliminado"');
        $params = array();

        if (!empty($filters['subject_ids'])) {
            $ids = array_map('intval', $filters['subject_ids']);
            $where[] = 'q.subject_id IN (' . implode(',', $ids) . ')';
        }
        if (!empty($filters['subject_id'])) {
            $where[] = 'q.subject_id = ?';
            $params[] = (int) $filters['subject_id'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'q.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['difficulty'])) {
            $where[] = 'q.difficulty = ?';
            $params[] = $filters['difficulty'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'q.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(q.statement LIKE ? OR q.tags LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
        }
        return array('WHERE ' . implode(' AND ', $where), $params);
    }

    public function findDetailed($questionId)
    {
        return Database::selectOne(
            'SELECT q.*, s.name AS subject_name, qt.code AS type_code, qt.name AS type_name,
                    qc.name AS category_name
             FROM questions q
             INNER JOIN subjects s ON s.id = q.subject_id
             INNER JOIN question_types qt ON qt.id = q.question_type_id
             LEFT JOIN question_categories qc ON qc.id = q.category_id
             WHERE q.id = ? LIMIT 1',
            array((int) $questionId)
        );
    }

    public function options($questionId)
    {
        return Database::select(
            'SELECT * FROM question_options WHERE question_id = ? ORDER BY sort_order, label',
            array((int) $questionId)
        );
    }

    public function replaceOptions($questionId, array $options)
    {
        Database::execute('DELETE FROM question_options WHERE question_id = ?', array((int) $questionId));
        $order = 1;
        foreach ($options as $option) {
            Database::execute(
                'INSERT INTO question_options (question_id, label, option_text, is_correct, sort_order)
                 VALUES (?,?,?,?,?)',
                array((int) $questionId, $option['label'], $option['text'], $option['is_correct'] ? 1 : 0, $order)
            );
            $order++;
        }
    }

    public function incrementVersion($questionId)
    {
        return Database::execute('UPDATE questions SET version = version + 1 WHERE id = ?', array((int) $questionId));
    }

    public function categories($subjectId = null)
    {
        if ($subjectId) {
            return Database::select(
                'SELECT * FROM question_categories WHERE status = "activo" AND (subject_id = ? OR subject_id IS NULL) ORDER BY name',
                array((int) $subjectId)
            );
        }
        return Database::select('SELECT * FROM question_categories WHERE status = "activo" ORDER BY name');
    }

    public function types($onlyAvailable = true)
    {
        $sql = 'SELECT * FROM question_types';
        if ($onlyAvailable) {
            $sql .= ' WHERE is_available = 1';
        }
        return Database::select($sql . ' ORDER BY sort_order');
    }

    /** Estadisticas de acierto/error (para reportes y deteccion de problemas). */
    public function statistics(array $subjectIds = array(), $limit = 10, $order = 'error')
    {
        $where = '';
        $params = array();
        if ($subjectIds) {
            $ids = array_map('intval', $subjectIds);
            $where = ' AND q.subject_id IN (' . implode(',', $ids) . ')';
        }
        $direction = $order === 'error' ? 'ASC' : 'DESC';
        return Database::select(
            'SELECT q.id, q.statement, q.difficulty, s.name AS subject_name,
                    COUNT(sa.id) AS times_answered,
                    SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) AS correct_answers,
                    ROUND(100 * SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) / COUNT(sa.id), 1) AS success_rate
             FROM questions q
             INNER JOIN subjects s ON s.id = q.subject_id
             INNER JOIN attempt_questions aq ON aq.question_id = q.id
             INNER JOIN student_answers sa ON sa.attempt_question_id = aq.id
             WHERE q.status <> "eliminado"' . $where . '
             GROUP BY q.id, q.statement, q.difficulty, s.name
             HAVING times_answered >= 1
             ORDER BY success_rate ' . $direction . ', times_answered DESC
             LIMIT ' . (int) $limit,
            $params
        );
    }
}
