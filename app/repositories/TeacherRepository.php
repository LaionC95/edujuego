<?php
namespace App\Repositories;

use App\Core\Database;

class TeacherRepository extends BaseRepository
{
    protected $table = 'teachers';

    public function paginate(array $filters, $limit, $offset)
    {
        $where = array('u.status <> "eliminado"');
        $params = array();
        if (!empty($filters['search'])) {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.cedula LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term; $params[] = $term; $params[] = $term;
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $rows = Database::select(
            'SELECT t.id, t.title, u.id AS user_id, u.cedula, u.first_name, u.last_name, u.status,
                    u.email, u.must_change_password,
                    (SELECT COUNT(*) FROM teacher_assignments ta WHERE ta.teacher_id = t.id AND ta.status = "activo") AS assignments
             FROM teachers t
             INNER JOIN users u ON u.id = t.user_id
             ' . $whereSql . '
             ORDER BY u.last_name, u.first_name
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $total = (int) Database::scalar(
            'SELECT COUNT(*) FROM teachers t INNER JOIN users u ON u.id = t.user_id ' . $whereSql,
            $params,
            0
        );
        return array('rows' => $rows, 'total' => $total);
    }

    public function findDetailed($teacherId)
    {
        return Database::selectOne(
            'SELECT t.*, u.cedula, u.first_name, u.last_name, u.email, u.status
             FROM teachers t INNER JOIN users u ON u.id = t.user_id
             WHERE t.id = ? LIMIT 1',
            array((int) $teacherId)
        );
    }

    public function findByUserId($userId)
    {
        return Database::selectOne('SELECT * FROM teachers WHERE user_id = ? LIMIT 1', array((int) $userId));
    }

    public function listActive()
    {
        return Database::select(
            'SELECT t.id, u.first_name, u.last_name, t.title
             FROM teachers t INNER JOIN users u ON u.id = t.user_id
             WHERE u.status = "activo" ORDER BY u.last_name, u.first_name'
        );
    }
}
