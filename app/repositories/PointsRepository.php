<?php
/**
 * Libro mayor de puntos. Nunca se modifica ni se borra un movimiento.
 */
namespace App\Repositories;

use App\Core\Database;

class PointsRepository
{
    /** Saldo cacheado, bloqueado para actualizacion dentro de una transaccion. */
    public function lockBalance($studentId)
    {
        Database::execute(
            'INSERT IGNORE INTO student_points_balance (student_id, balance) VALUES (?,0)',
            array((int) $studentId)
        );
        return Database::selectOne(
            'SELECT * FROM student_points_balance WHERE student_id = ? FOR UPDATE',
            array((int) $studentId)
        );
    }

    public function balance($studentId)
    {
        return (int) Database::scalar(
            'SELECT balance FROM student_points_balance WHERE student_id = ?',
            array((int) $studentId),
            0
        );
    }

    /** Saldo reconstruido desde el historial (auditoria/verificacion). */
    public function ledgerBalance($studentId)
    {
        return (int) Database::scalar(
            'SELECT COALESCE(SUM(amount),0) FROM points_transactions WHERE student_id = ?',
            array((int) $studentId),
            0
        );
    }

    public function insertTransaction(array $data)
    {
        Database::execute(
            'INSERT INTO points_transactions
             (student_id, amount, source, concept, reference_type, reference_id, balance_after,
              academic_period_id, created_by_user_id)
             VALUES (?,?,?,?,?,?,?,?,?)',
            array(
                (int) $data['student_id'], (int) $data['amount'], $data['source'], $data['concept'],
                $data['reference_type'], $data['reference_id'], (int) $data['balance_after'],
                $data['academic_period_id'], $data['created_by_user_id']
            )
        );
        return Database::lastInsertId();
    }

    public function updateBalance($studentId, $newBalance, $earned, $spent)
    {
        return Database::execute(
            'UPDATE student_points_balance
             SET balance = ?, lifetime_earned = lifetime_earned + ?, lifetime_spent = lifetime_spent + ?
             WHERE student_id = ?',
            array((int) $newBalance, (int) $earned, (int) $spent, (int) $studentId)
        );
    }

    public function referenceExists($source, $referenceType, $referenceId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM points_transactions
             WHERE source = ? AND reference_type = ? AND reference_id = ?',
            array($source, $referenceType, (int) $referenceId),
            0
        ) > 0;
    }

    public function history($studentId, $limit = 50, $offset = 0)
    {
        return Database::select(
            'SELECT pt.*, CONCAT(u.first_name, " ", u.last_name) AS created_by_name
             FROM points_transactions pt
             LEFT JOIN users u ON u.id = pt.created_by_user_id
             WHERE pt.student_id = ?
             ORDER BY pt.id DESC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            array((int) $studentId)
        );
    }

    public function countHistory($studentId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM points_transactions WHERE student_id = ?',
            array((int) $studentId),
            0
        );
    }

    public function totals()
    {
        return Database::selectOne(
            'SELECT COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END),0) AS earned,
                    COALESCE(SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END),0) AS spent
             FROM points_transactions'
        );
    }
}
