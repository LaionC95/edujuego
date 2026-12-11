<?php
namespace App\Repositories;

use App\Core\Database;

class UserRepository extends BaseRepository
{
    protected $table = 'users';

    /** Usuario + rol + perfil (estudiante/docente) en una sola consulta. */
    public function findByCedula($cedula)
    {
        return Database::selectOne(
            'SELECT u.*, r.code AS role_code, s.id AS student_id, t.id AS teacher_id
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN students s ON s.user_id = u.id
             LEFT JOIN teachers t ON t.user_id = u.id
             WHERE u.cedula = ? LIMIT 1',
            array($cedula)
        );
    }

    public function findWithRole($id)
    {
        return Database::selectOne(
            'SELECT u.*, r.code AS role_code, s.id AS student_id, t.id AS teacher_id
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN students s ON s.user_id = u.id
             LEFT JOIN teachers t ON t.user_id = u.id
             WHERE u.id = ? LIMIT 1',
            array((int) $id)
        );
    }

    public function cedulaExists($cedula, $exceptUserId = null)
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE cedula = ?';
        $params = array($cedula);
        if ($exceptUserId) {
            $sql .= ' AND id <> ?';
            $params[] = (int) $exceptUserId;
        }
        return (int) Database::scalar($sql, $params, 0) > 0;
    }

    public function updatePassword($userId, $hash, $mustChange = 0)
    {
        return Database::execute(
            'UPDATE users SET password_hash = ?, must_change_password = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?',
            array($hash, (int) $mustChange, (int) $userId)
        );
    }

    public function registerSuccessfulLogin($userId)
    {
        return Database::execute(
            'UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?',
            array((int) $userId)
        );
    }

    public function registerFailedAttempt($userId, $maxAttempts, $lockMinutes)
    {
        Database::execute('UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = ?', array((int) $userId));
        Database::execute(
            'UPDATE users SET locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE)
             WHERE id = ? AND failed_attempts >= ?',
            array((int) $lockMinutes, (int) $userId, (int) $maxAttempts)
        );
    }

    public function logAttempt($cedula, $ip, $success, $userAgent)
    {
        Database::execute(
            'INSERT INTO login_attempts (cedula, ip_address, success, user_agent) VALUES (?,?,?,?)',
            array(substr($cedula, 0, 20), $ip, $success ? 1 : 0, $userAgent)
        );
    }

    /** Intentos fallidos recientes desde una IP (defensa adicional). */
    public function recentFailuresFromIp($ip, $minutes = 15)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = ? AND success = 0 AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)',
            array($ip, (int) $minutes),
            0
        );
    }
}
