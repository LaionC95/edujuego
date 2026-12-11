<?php
/**
 * Rankings agregados por SQL. Nunca se cargan miles de filas en PHP
 * para ordenarlas: la agregacion la hace el motor con indices.
 */
namespace App\Repositories;

use App\Core\Database;

class RankingRepository
{
    /**
     * @param array $filters course_id, subject_id, level_id, period_id, since (fecha)
     */
    public function top(array $filters = array(), $limit = 5)
    {
        $where = array('u.status = "activo"');
        $params = array();
        $joins = '';

        if (!empty($filters['since'])) {
            $where[] = 'pt.created_at >= ?';
            $params[] = $filters['since'];
        }
        if (!empty($filters['period_id'])) {
            $where[] = 'pt.academic_period_id = ?';
            $params[] = (int) $filters['period_id'];
        }
        if (!empty($filters['course_id'])) {
            $where[] = 'e.course_id = ?';
            $params[] = (int) $filters['course_id'];
        }
        // Ranking por materia o nivel: se restringe a puntos de intentos.
        if (!empty($filters['subject_id']) || !empty($filters['level_id'])) {
            $joins .= ' INNER JOIN student_attempts sa ON sa.id = pt.reference_id
                        AND pt.reference_type = "attempt" AND pt.source = "quiz"';
            if (!empty($filters['subject_id'])) {
                $where[] = 'sa.subject_id = ?';
                $params[] = (int) $filters['subject_id'];
            }
            if (!empty($filters['level_id'])) {
                $where[] = 'sa.level_id = ?';
                $params[] = (int) $filters['level_id'];
            }
        }

        return Database::select(
            'SELECT st.id AS student_id, st.alias, u.first_name, u.last_name,
                    c.display_name AS course_name,
                    COALESCE(SUM(CASE WHEN pt.amount > 0 THEN pt.amount ELSE 0 END),0) AS points
             FROM points_transactions pt
             INNER JOIN students st ON st.id = pt.student_id
             INNER JOIN users u ON u.id = st.user_id
             LEFT JOIN student_enrollments e ON e.student_id = st.id AND e.status = "activo"
             LEFT JOIN courses c ON c.id = e.course_id
             ' . $joins . '
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY st.id, st.alias, u.first_name, u.last_name, c.display_name
             HAVING points > 0
             ORDER BY points DESC, u.last_name ASC
             LIMIT ' . (int) $limit,
            $params
        );
    }

    /** Posicion del estudiante dentro de su curso (para mostrarle su lugar). */
    public function positionInCourse($studentId, $courseId)
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) + 1 AS position FROM (
                SELECT st.id, COALESCE(SUM(CASE WHEN pt.amount > 0 THEN pt.amount ELSE 0 END),0) AS points
                FROM students st
                INNER JOIN student_enrollments e ON e.student_id = st.id AND e.status = "activo"
                LEFT JOIN points_transactions pt ON pt.student_id = st.id
                WHERE e.course_id = ?
                GROUP BY st.id
             ) t
             WHERE t.points > (
                SELECT COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END),0)
                FROM points_transactions WHERE student_id = ?
             )',
            array((int) $courseId, (int) $studentId)
        );
        return $row ? (int) $row['position'] : null;
    }

    public function courseAverages($periodId = null)
    {
        $sql = 'SELECT c.display_name AS course_name, ROUND(AVG(sa.score),2) AS average,
                       COUNT(sa.id) AS attempts
                FROM student_attempts sa
                INNER JOIN courses c ON c.id = sa.course_id
                WHERE sa.status IN ("completado","expirado") AND sa.score IS NOT NULL';
        $params = array();
        if ($periodId) {
            $sql .= ' AND sa.academic_period_id = ?';
            $params[] = (int) $periodId;
        }
        $sql .= ' GROUP BY c.id, c.display_name ORDER BY average DESC';
        return Database::select($sql, $params);
    }

    public function subjectAverages($periodId = null)
    {
        $sql = 'SELECT s.name AS subject_name, ROUND(AVG(sa.score),2) AS average, COUNT(sa.id) AS attempts
                FROM student_attempts sa
                INNER JOIN subjects s ON s.id = sa.subject_id
                WHERE sa.status IN ("completado","expirado") AND sa.score IS NOT NULL';
        $params = array();
        if ($periodId) {
            $sql .= ' AND sa.academic_period_id = ?';
            $params[] = (int) $periodId;
        }
        $sql .= ' GROUP BY s.id, s.name ORDER BY average DESC';
        return Database::select($sql, $params);
    }
}
