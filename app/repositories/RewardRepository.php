<?php
namespace App\Repositories;

use App\Core\Database;

class RewardRepository extends BaseRepository
{
    protected $table = 'rewards';

    public function listAvailable()
    {
        return Database::select(
            'SELECT * FROM rewards
             WHERE status = "activo" AND (unlimited_stock = 1 OR stock > 0)
             ORDER BY price_points ASC'
        );
    }

    public function listAll()
    {
        return Database::select('SELECT r.*, (SELECT COUNT(*) FROM reward_redemptions rr WHERE rr.reward_id = r.id
                            AND rr.status <> "cancelado") AS redemption_count
             FROM rewards r WHERE r.status <> "eliminado" ORDER BY r.price_points');
    }

    /** Bloquea la recompensa para evitar sobreventa de stock. */
    public function lockReward($rewardId)
    {
        return Database::selectOne('SELECT * FROM rewards WHERE id = ? FOR UPDATE', array((int) $rewardId));
    }

    public function decreaseStock($rewardId)
    {
        // La condicion stock > 0 evita stock negativo aun con concurrencia.
        return Database::execute(
            'UPDATE rewards SET stock = stock - 1 WHERE id = ? AND unlimited_stock = 0 AND stock > 0',
            array((int) $rewardId)
        );
    }

    public function increaseStock($rewardId)
    {
        return Database::execute(
            'UPDATE rewards SET stock = stock + 1 WHERE id = ? AND unlimited_stock = 0',
            array((int) $rewardId)
        );
    }

    public function createRedemption(array $data)
    {
        Database::execute(
            'INSERT INTO reward_redemptions
             (student_id, reward_id, price_points, reward_name, status, idempotency_key, requested_at)
             VALUES (?,?,?,?,?,?,NOW())',
            array(
                (int) $data['student_id'], (int) $data['reward_id'], (int) $data['price_points'],
                $data['reward_name'], $data['status'], $data['idempotency_key']
            )
        );
        return Database::lastInsertId();
    }

    public function findRedemption($id)
    {
        return Database::selectOne(
            'SELECT r.*, u.first_name, u.last_name, c.display_name AS course_name
             FROM reward_redemptions r
             INNER JOIN students s ON s.id = r.student_id
             INNER JOIN users u ON u.id = s.user_id
             LEFT JOIN student_enrollments e ON e.student_id = s.id AND e.status = "activo"
             LEFT JOIN courses c ON c.id = e.course_id
             WHERE r.id = ? LIMIT 1',
            array((int) $id)
        );
    }

    public function redemptionsByStudent($studentId)
    {
        return Database::select(
            'SELECT * FROM reward_redemptions WHERE student_id = ? ORDER BY id DESC LIMIT 50',
            array((int) $studentId)
        );
    }

    public function countRedemptionsByStudent($studentId, $rewardId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM reward_redemptions
             WHERE student_id = ? AND reward_id = ? AND status <> "cancelado"',
            array((int) $studentId, (int) $rewardId),
            0
        );
    }

    public function paginateRedemptions(array $filters, $limit, $offset)
    {
        $where = array('1=1');
        $params = array();
        if (!empty($filters['status'])) {
            $where[] = 'r.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR r.reward_name LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term; $params[] = $term; $params[] = $term;
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $from = 'FROM reward_redemptions r
                 INNER JOIN students s ON s.id = r.student_id
                 INNER JOIN users u ON u.id = s.user_id
                 LEFT JOIN student_enrollments e ON e.student_id = s.id AND e.status = "activo"
                 LEFT JOIN courses c ON c.id = e.course_id';

        $rows = Database::select(
            'SELECT r.*, u.first_name, u.last_name, c.display_name AS course_name ' . $from . ' ' . $whereSql . '
             ORDER BY r.requested_at DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $total = (int) Database::scalar('SELECT COUNT(*) ' . $from . ' ' . $whereSql, $params, 0);
        return array('rows' => $rows, 'total' => $total);
    }

    public function updateRedemptionStatus($id, $status, $userId, $notes = null)
    {
        return Database::execute(
            'UPDATE reward_redemptions SET status = ?, processed_at = NOW(), processed_by = ?, notes = ? WHERE id = ?',
            array($status, (int) $userId, $notes, (int) $id)
        );
    }

    public function lockRedemption($id)
    {
        return Database::selectOne('SELECT * FROM reward_redemptions WHERE id = ? FOR UPDATE', array((int) $id));
    }
}
