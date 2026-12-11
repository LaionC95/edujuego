<?php
namespace App\Repositories;

use App\Core\Database;

class AuditRepository
{
    public function log(array $data)
    {
        return Database::execute(
            'INSERT INTO audit_logs
             (user_id, role_code, action, module, entity_type, entity_id, description, meta, ip_address, user_agent)
             VALUES (?,?,?,?,?,?,?,?,?,?)',
            array(
                $data['user_id'], $data['role_code'], $data['action'], $data['module'],
                $data['entity_type'], $data['entity_id'], $data['description'],
                $data['meta'], $data['ip_address'], $data['user_agent']
            )
        );
    }

    public function paginate(array $filters, $limit, $offset)
    {
        $where = array('1=1');
        $params = array();

        if (!empty($filters['module'])) {
            $where[] = 'a.module = ?';
            $params[] = $filters['module'];
        }
        if (!empty($filters['action'])) {
            $where[] = 'a.action = ?';
            $params[] = $filters['action'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'a.user_id = ?';
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'a.created_at >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'a.created_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $rows = Database::select(
            'SELECT a.*, CONCAT(u.first_name, " ", u.last_name) AS user_name, u.cedula
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ' . $whereSql . '
             ORDER BY a.id DESC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $total = (int) Database::scalar('SELECT COUNT(*) FROM audit_logs a ' . $whereSql, $params, 0);
        return array('rows' => $rows, 'total' => $total);
    }

    public function modules()
    {
        return Database::select('SELECT DISTINCT module FROM audit_logs ORDER BY module');
    }

    public function recent($limit = 10)
    {
        return Database::select(
            'SELECT a.action, a.module, a.description, a.created_at,
                    CONCAT(u.first_name, " ", u.last_name) AS user_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT ' . (int) $limit
        );
    }
}
