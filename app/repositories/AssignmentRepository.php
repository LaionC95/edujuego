<?php
/**
 * Distributivo: curso + materia + docente + periodo.
 * Es la unidad de autorizacion del docente.
 */
namespace App\Repositories;

use App\Core\Database;

class AssignmentRepository extends BaseRepository
{
    protected $table = 'teacher_assignments';

    public function listDetailed(array $filters = array())
    {
        $where = array('ta.status <> "eliminado"');
        $params = array();

        if (!empty($filters['period_id'])) {
            $where[] = 'ta.academic_period_id = ?';
            $params[] = (int) $filters['period_id'];
        }
        if (!empty($filters['teacher_id'])) {
            $where[] = 'ta.teacher_id = ?';
            $params[] = (int) $filters['teacher_id'];
        }
        if (!empty($filters['course_id'])) {
            $where[] = 'ta.course_id = ?';
            $params[] = (int) $filters['course_id'];
        }

        return Database::select(
            'SELECT ta.*, c.display_name AS course_name, s.name AS subject_name, s.icon AS subject_icon,
                    s.color AS subject_color, p.name AS period_name, y.name AS year_name,
                    u.first_name, u.last_name, t.title,
                    CONCAT(u.last_name, " ", u.first_name) AS teacher_name,
                    (SELECT COUNT(*) FROM subject_cards sc WHERE sc.teacher_assignment_id = ta.id
                        AND sc.status <> "eliminado") AS card_count
             FROM teacher_assignments ta
             INNER JOIN courses c  ON c.id = ta.course_id
             INNER JOIN subjects s ON s.id = ta.subject_id
             INNER JOIN academic_periods p ON p.id = ta.academic_period_id
             INNER JOIN academic_years y   ON y.id = p.academic_year_id
             INNER JOIN teachers t ON t.id = ta.teacher_id
             INNER JOIN users u    ON u.id = t.user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.sort_order, s.sort_order',
            $params
        );
    }

    public function findDetailed($id)
    {
        return Database::selectOne(
            'SELECT ta.*, c.display_name AS course_name, s.name AS subject_name, s.color AS subject_color,
                    p.name AS period_name, p.academic_year_id, u.first_name, u.last_name
             FROM teacher_assignments ta
             INNER JOIN courses c  ON c.id = ta.course_id
             INNER JOIN subjects s ON s.id = ta.subject_id
             INNER JOIN academic_periods p ON p.id = ta.academic_period_id
             INNER JOIN teachers t ON t.id = ta.teacher_id
             INNER JOIN users u    ON u.id = t.user_id
             WHERE ta.id = ? LIMIT 1',
            array((int) $id)
        );
    }

    /** Asignaciones activas de un docente en el periodo vigente. */
    public function forTeacher($teacherId, $periodId = null)
    {
        $sql = 'SELECT ta.*, c.display_name AS course_name, s.name AS subject_name, s.icon AS subject_icon,
                       s.color AS subject_color, p.name AS period_name
                FROM teacher_assignments ta
                INNER JOIN courses c  ON c.id = ta.course_id
                INNER JOIN subjects s ON s.id = ta.subject_id
                INNER JOIN academic_periods p ON p.id = ta.academic_period_id
                WHERE ta.teacher_id = ? AND ta.status = "activo"';
        $params = array((int) $teacherId);
        if ($periodId) {
            $sql .= ' AND ta.academic_period_id = ?';
            $params[] = (int) $periodId;
        }
        $sql .= ' ORDER BY c.sort_order, s.sort_order';
        return Database::select($sql, $params);
    }

    public function exists($courseId, $subjectId, $periodId, $exceptId = null)
    {
        $sql = 'SELECT COUNT(*) FROM teacher_assignments
                WHERE course_id = ? AND subject_id = ? AND academic_period_id = ? AND status <> "eliminado"';
        $params = array((int) $courseId, (int) $subjectId, (int) $periodId);
        if ($exceptId) {
            $sql .= ' AND id <> ?';
            $params[] = (int) $exceptId;
        }
        return (int) Database::scalar($sql, $params, 0) > 0;
    }

    /** Verifica que la asignacion pertenezca al docente indicado. */
    public function belongsToTeacher($assignmentId, $teacherId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM teacher_assignments WHERE id = ? AND teacher_id = ? AND status = "activo"',
            array((int) $assignmentId, (int) $teacherId),
            0
        ) > 0;
    }

    /** Materias visibles para un estudiante segun su curso y periodo. */
    public function forStudent($studentId)
    {
        return Database::select(
            'SELECT ta.id AS assignment_id, s.id AS subject_id, s.name AS subject_name, s.icon, s.color,
                    sc.id AS card_id, sc.name AS card_name, sc.description AS card_description,
                    sc.image_path, sc.background_path,
                    (SELECT COUNT(*) FROM levels l WHERE l.subject_card_id = sc.id
                        AND l.status IN ("publicado","activo")) AS total_levels,
                    (SELECT COUNT(*) FROM level_results lr
                        INNER JOIN levels l2 ON l2.id = lr.level_id
                        WHERE l2.subject_card_id = sc.id AND lr.student_id = ? AND lr.completed = 1) AS completed_levels
             FROM student_enrollments e
             INNER JOIN teacher_assignments ta ON ta.course_id = e.course_id AND ta.status = "activo"
             INNER JOIN academic_periods p ON p.id = ta.academic_period_id AND p.status = "activo"
             INNER JOIN academic_years y ON y.id = p.academic_year_id AND y.is_current = 1
             INNER JOIN subjects s ON s.id = ta.subject_id AND s.status = "activo"
             INNER JOIN subject_cards sc ON sc.teacher_assignment_id = ta.id AND sc.status = "activo"
             WHERE e.student_id = ? AND e.status = "activo"
             ORDER BY s.sort_order, sc.sort_order',
            array((int) $studentId, (int) $studentId)
        );
    }
}
