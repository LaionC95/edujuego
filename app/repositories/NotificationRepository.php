<?php
namespace App\Repositories;

use App\Core\Database;

class NotificationRepository
{
    public function create($userId, $title, $message, $type = 'info', $url = null, $icon = null)
    {
        return Database::execute(
            'INSERT INTO notifications (user_id, type, icon, title, message, url) VALUES (?,?,?,?,?,?)',
            array((int) $userId, $type, $icon, mb_substr($title, 0, 120), mb_substr($message, 0, 400), $url)
        );
    }

    public function forUser($userId, $limit = 15)
    {
        return Database::select(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int) $limit,
            array((int) $userId)
        );
    }

    public function unreadCount($userId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL',
            array((int) $userId),
            0
        );
    }

    public function markAllRead($userId)
    {
        return Database::execute(
            'UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL',
            array((int) $userId)
        );
    }
}
