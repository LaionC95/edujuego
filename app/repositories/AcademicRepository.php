<?php
/** Anios lectivos, periodos y cursos. */
namespace App\Repositories;

use App\Core\Database;

class AcademicRepository
{
    // ---------------------------- Anios -----------------------------
    public function years()
    {
        return Database::select('SELECT * FROM academic_years WHERE status <> "eliminado" ORDER BY start_date DESC');
    }

    public function findYear($id)
    {
        return Database::selectOne('SELECT * FROM academic_years WHERE id = ?', array((int) $id));
    }

    public function currentYear()
    {
        return Database::selectOne('SELECT * FROM academic_years WHERE is_current = 1 AND status = "activo" LIMIT 1');
    }

    public function createYear(array $data)
    {
        Database::execute(
            'INSERT INTO academic_years (name, start_date, end_date, status) VALUES (?,?,?,?)',
            array($data['name'], $data['start_date'], $data['end_date'], $data['status'])
        );
        return Database::lastInsertId();
    }

    public function updateYear($id, array $data)
    {
        return Database::execute(
            'UPDATE academic_years SET name = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?',
            array($data['name'], $data['start_date'], $data['end_date'], $data['status'], (int) $id)
        );
    }

    public function setCurrentYear($id)
    {
        return Database::transaction(function () use ($id) {
            Database::execute('UPDATE academic_years SET is_current = 0');
            Database::execute('UPDATE academic_years SET is_current = 1, status = "activo" WHERE id = ?', array((int) $id));
            return true;
        });
    }

    // --------------------------- Periodos ----------------------------
    public function periods($yearId = null)
    {
        if ($yearId) {
            return Database::select(
                'SELECT p.*, y.name AS year_name FROM academic_periods p
                 INNER JOIN academic_years y ON y.id = p.academic_year_id
                 WHERE p.academic_year_id = ? AND p.status <> "eliminado" ORDER BY p.ordinal',
                array((int) $yearId)
            );
        }
        return Database::select(
            'SELECT p.*, y.name AS year_name FROM academic_periods p
             INNER JOIN academic_years y ON y.id = p.academic_year_id
             WHERE p.status <> "eliminado" ORDER BY y.start_date DESC, p.ordinal'
        );
    }

    public function findPeriod($id)
    {
        return Database::selectOne(
            'SELECT p.*, y.name AS year_name FROM academic_periods p
             INNER JOIN academic_years y ON y.id = p.academic_year_id WHERE p.id = ?',
            array((int) $id)
        );
    }

    public function currentPeriod()
    {
        $period = Database::selectOne(
            'SELECT p.* FROM academic_periods p
             INNER JOIN academic_years y ON y.id = p.academic_year_id
             WHERE p.is_current = 1 AND p.status = "activo" AND y.is_current = 1 LIMIT 1'
        );
        if ($period) {
            return $period;
        }
        // Alternativa: el periodo cuyo rango contiene la fecha de hoy.
        return Database::selectOne(
            'SELECT p.* FROM academic_periods p
             INNER JOIN academic_years y ON y.id = p.academic_year_id
             WHERE y.is_current = 1 AND p.status = "activo" AND CURDATE() BETWEEN p.start_date AND p.end_date
             ORDER BY p.ordinal LIMIT 1'
        );
    }

    public function createPeriod(array $data)
    {
        Database::execute(
            'INSERT INTO academic_periods (academic_year_id, name, ordinal, start_date, end_date, status)
             VALUES (?,?,?,?,?,?)',
            array((int) $data['academic_year_id'], $data['name'], (int) $data['ordinal'],
                  $data['start_date'], $data['end_date'], $data['status'])
        );
        return Database::lastInsertId();
    }

    public function updatePeriod($id, array $data)
    {
        return Database::execute(
            'UPDATE academic_periods SET name = ?, ordinal = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?',
            array($data['name'], (int) $data['ordinal'], $data['start_date'], $data['end_date'], $data['status'], (int) $id)
        );
    }

    public function setCurrentPeriod($id)
    {
        return Database::transaction(function () use ($id) {
            Database::execute('UPDATE academic_periods SET is_current = 0');
            Database::execute('UPDATE academic_periods SET is_current = 1 WHERE id = ?', array((int) $id));
            return true;
        });
    }

    public function deletePeriod($id)
    {
        return Database::execute('UPDATE academic_periods SET status = "eliminado" WHERE id = ?', array((int) $id));
    }

    // ---------------------------- Cursos -----------------------------
    public function courses($yearId = null)
    {
        $sql = 'SELECT c.*, y.name AS year_name,
                       (SELECT COUNT(*) FROM student_enrollments e WHERE e.course_id = c.id AND e.status = "activo") AS students
                FROM courses c
                INNER JOIN academic_years y ON y.id = c.academic_year_id
                WHERE c.status <> "eliminado"';
        $params = array();
        if ($yearId) {
            $sql .= ' AND c.academic_year_id = ?';
            $params[] = (int) $yearId;
        }
        $sql .= ' ORDER BY c.sort_order, c.display_name';
        return Database::select($sql, $params);
    }

    public function findCourse($id)
    {
        return Database::selectOne('SELECT * FROM courses WHERE id = ?', array((int) $id));
    }

    public function createCourse(array $data)
    {
        Database::execute(
            'INSERT INTO courses (academic_year_id, grade_level, parallel, display_name, sort_order, status)
             VALUES (?,?,?,?,?,?)',
            array((int) $data['academic_year_id'], $data['grade_level'], $data['parallel'],
                  $data['display_name'], (int) $data['sort_order'], $data['status'])
        );
        return Database::lastInsertId();
    }

    public function updateCourse($id, array $data)
    {
        return Database::execute(
            'UPDATE courses SET grade_level = ?, parallel = ?, display_name = ?, sort_order = ?, status = ? WHERE id = ?',
            array($data['grade_level'], $data['parallel'], $data['display_name'],
                  (int) $data['sort_order'], $data['status'], (int) $id)
        );
    }

    public function deleteCourse($id)
    {
        return Database::execute('UPDATE courses SET status = "eliminado" WHERE id = ?', array((int) $id));
    }
}
