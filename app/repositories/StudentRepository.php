<?php
namespace App\Repositories;

use App\Core\Database;

class StudentRepository extends BaseRepository
{
    protected $table = 'students';

    public function findDetailed($studentId)
    {
        return Database::selectOne(
            'SELECT s.*, u.cedula, u.first_name, u.last_name, u.status, u.email,
                    e.course_id, c.display_name AS course_name, c.academic_year_id,
                    COALESCE(b.balance,0) AS points_balance
             FROM students s
             INNER JOIN users u ON u.id = s.user_id
             LEFT JOIN student_enrollments e ON e.student_id = s.id AND e.status = "activo"
             LEFT JOIN courses c ON c.id = e.course_id
             LEFT JOIN student_points_balance b ON b.student_id = s.id
             WHERE s.id = ? LIMIT 1',
            array((int) $studentId)
        );
    }

    /** Listado paginado con filtros. Sin SELECT * innecesarios. */
    public function paginate(array $filters, $limit, $offset)
    {
        list($where, $params) = $this->buildFilters($filters);

        $rows = Database::select(
            'SELECT s.id, u.cedula, u.first_name, u.last_name, u.status,
                    c.display_name AS course_name, COALESCE(b.balance,0) AS points_balance,
                    (SELECT COUNT(*) FROM level_results lr WHERE lr.student_id = s.id AND lr.completed = 1)
                        AS completed_levels
             FROM students s
             INNER JOIN users u ON u.id = s.user_id
             LEFT JOIN student_enrollments e ON e.student_id = s.id AND e.status = "activo"
             LEFT JOIN courses c ON c.id = e.course_id
             LEFT JOIN student_points_balance b ON b.student_id = s.id
             ' . $where . '
             ORDER BY u.last_name, u.first_name
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );

        $total = (int) Database::scalar(
            'SELECT COUNT(*)
             FROM students s
             INNER JOIN users u ON u.id = s.user_id
             LEFT JOIN student_enrollments e ON e.student_id = s.id AND e.status = "activo"
             LEFT JOIN courses c ON c.id = e.course_id
             ' . $where,
            $params,
            0
        );

        return array('rows' => $rows, 'total' => $total);
    }

    private function buildFilters(array $filters)
    {
        $where = array('u.status <> "eliminado"');
        $params = array();

        if (!empty($filters['search'])) {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.cedula LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['course_id'])) {
            $where[] = 'e.course_id = ?';
            $params[] = (int) $filters['course_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.status = ?';
            $params[] = $filters['status'];
        }
        return array('WHERE ' . implode(' AND ', $where), $params);
    }

    public function findByUserId($userId)
    {
        return Database::selectOne('SELECT * FROM students WHERE user_id = ? LIMIT 1', array((int) $userId));
    }

    public function currentEnrollment($studentId)
    {
        return Database::selectOne(
            'SELECT e.*, c.display_name, c.grade_level, c.parallel
             FROM student_enrollments e
             INNER JOIN courses c ON c.id = e.course_id
             INNER JOIN academic_years y ON y.id = e.academic_year_id
             WHERE e.student_id = ? AND e.status = "activo" AND y.is_current = 1
             LIMIT 1',
            array((int) $studentId)
        );
    }

    public function enroll($studentId, $courseId, $academicYearId)
    {
        return Database::execute(
            'INSERT INTO student_enrollments (student_id, course_id, academic_year_id, status)
             VALUES (?,?,?,"activo")
             ON DUPLICATE KEY UPDATE course_id = VALUES(course_id), status = "activo"',
            array((int) $studentId, (int) $courseId, (int) $academicYearId)
        );
    }

    public function createBalanceRow($studentId)
    {
        return Database::execute(
            'INSERT IGNORE INTO student_points_balance (student_id, balance) VALUES (?,0)',
            array((int) $studentId)
        );
    }

    public function countByCourse($courseId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM student_enrollments WHERE course_id = ? AND status = "activo"',
            array((int) $courseId),
            0
        );
    }

    public function listByCourse($courseId)
    {
        return Database::select(
            'SELECT s.id, s.alias, u.first_name, u.last_name, COALESCE(b.balance,0) AS points_balance
             FROM student_enrollments e
             INNER JOIN students s ON s.id = e.student_id
             INNER JOIN users u ON u.id = s.user_id
             LEFT JOIN student_points_balance b ON b.student_id = s.id
             WHERE e.course_id = ? AND e.status = "activo" AND u.status = "activo"
             ORDER BY u.last_name, u.first_name',
            array((int) $courseId)
        );
    }
}
