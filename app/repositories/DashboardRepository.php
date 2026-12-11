<?php
/** Consultas agregadas para los tableros. Todo se resuelve en SQL. */
namespace App\Repositories;

use App\Core\Database;

class DashboardRepository
{
    public function adminCounters()
    {
        return Database::selectOne(
            'SELECT
                (SELECT COUNT(*) FROM students st INNER JOIN users u ON u.id = st.user_id WHERE u.status = "activo") AS students,
                (SELECT COUNT(*) FROM teachers t INNER JOIN users u ON u.id = t.user_id WHERE u.status = "activo") AS teachers,
                (SELECT COUNT(*) FROM courses WHERE status = "activo") AS courses,
                (SELECT COUNT(*) FROM subjects WHERE status = "activo") AS subjects,
                (SELECT COUNT(*) FROM levels WHERE status IN ("publicado","activo")) AS levels,
                (SELECT COUNT(*) FROM questions WHERE status = "activo") AS questions,
                (SELECT COUNT(*) FROM student_attempts WHERE status IN ("completado","expirado")) AS attempts,
                (SELECT COUNT(*) FROM reward_redemptions WHERE status = "pendiente") AS pending_redemptions'
        );
    }

    public function participationByCourse($periodId = null)
    {
        $sql = 'SELECT c.display_name AS course_name,
                       COUNT(DISTINCT sa.student_id) AS active_students,
                       (SELECT COUNT(*) FROM student_enrollments e WHERE e.course_id = c.id AND e.status = "activo") AS total_students,
                       COUNT(sa.id) AS attempts
                FROM courses c
                LEFT JOIN student_attempts sa ON sa.course_id = c.id AND sa.status IN ("completado","expirado")';
        $params = array();
        if ($periodId) {
            $sql .= ' AND sa.academic_period_id = ?';
            $params[] = (int) $periodId;
        }
        $sql .= ' WHERE c.status = "activo" GROUP BY c.id, c.display_name ORDER BY c.sort_order';
        return Database::select($sql, $params);
    }

    public function attemptsPerDay($days = 14)
    {
        return Database::select(
            'SELECT DATE(finished_at) AS day, COUNT(*) AS total
             FROM student_attempts
             WHERE finished_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) AND status IN ("completado","expirado")
             GROUP BY DATE(finished_at)
             ORDER BY day',
            array((int) $days)
        );
    }

    public function levelsCompleted()
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM level_results WHERE completed = 1', array(), 0);
    }

    /** Estudiantes que no han rendido ningun nivel (alerta de participacion). */
    public function studentsWithoutActivity($limit = 50)
    {
        return Database::select(
            'SELECT u.first_name, u.last_name, c.display_name AS course_name
             FROM students st
             INNER JOIN users u ON u.id = st.user_id AND u.status = "activo"
             LEFT JOIN student_enrollments e ON e.student_id = st.id AND e.status = "activo"
             LEFT JOIN courses c ON c.id = e.course_id
             WHERE NOT EXISTS (SELECT 1 FROM student_attempts sa WHERE sa.student_id = st.id)
             ORDER BY c.sort_order, u.last_name
             LIMIT ' . (int) $limit
        );
    }

    public function teacherCounters($teacherId)
    {
        return Database::selectOne(
            'SELECT
                (SELECT COUNT(*) FROM teacher_assignments WHERE teacher_id = ? AND status = "activo") AS assignments,
                (SELECT COUNT(*) FROM subject_cards sc
                   INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
                   WHERE ta.teacher_id = ? AND sc.status <> "eliminado") AS cards,
                (SELECT COUNT(*) FROM levels l
                   INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
                   INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
                   WHERE ta.teacher_id = ? AND l.status <> "eliminado") AS levels,
                (SELECT COUNT(*) FROM student_attempts sa
                   INNER JOIN levels l ON l.id = sa.level_id
                   INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
                   INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
                   WHERE ta.teacher_id = ? AND sa.status IN ("completado","expirado")) AS attempts,
                (SELECT ROUND(AVG(sa.score),2) FROM student_attempts sa
                   INNER JOIN levels l ON l.id = sa.level_id
                   INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
                   INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
                   WHERE ta.teacher_id = ? AND sa.status IN ("completado","expirado")) AS average_score',
            array((int) $teacherId, (int) $teacherId, (int) $teacherId, (int) $teacherId, (int) $teacherId)
        );
    }

    public function studentSummary($studentId)
    {
        return Database::selectOne(
            'SELECT
                (SELECT COALESCE(balance,0) FROM student_points_balance WHERE student_id = ?) AS points,
                (SELECT COUNT(*) FROM level_results WHERE student_id = ? AND completed = 1) AS completed_levels,
                (SELECT COUNT(*) FROM student_attempts WHERE student_id = ? AND status IN ("completado","expirado")) AS attempts,
                (SELECT ROUND(AVG(score),2) FROM student_attempts WHERE student_id = ? AND status IN ("completado","expirado")) AS average_score',
            array((int) $studentId, (int) $studentId, (int) $studentId, (int) $studentId)
        );
    }
}
