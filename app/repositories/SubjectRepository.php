<?php
namespace App\Repositories;

use App\Core\Database;

class SubjectRepository extends BaseRepository
{
    protected $table = 'subjects';

    public function listAll($onlyActive = false)
    {
        $sql = 'SELECT * FROM subjects WHERE status <> "eliminado"';
        if ($onlyActive) {
            $sql .= ' AND status = "activo"';
        }
        $sql .= ' ORDER BY sort_order, name';
        return Database::select($sql);
    }

    public function nameExists($name, $exceptId = null)
    {
        $sql = 'SELECT COUNT(*) FROM subjects WHERE name = ? AND status <> "eliminado"';
        $params = array($name);
        if ($exceptId) {
            $sql .= ' AND id <> ?';
            $params[] = (int) $exceptId;
        }
        return (int) Database::scalar($sql, $params, 0) > 0;
    }
}
