<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Repositories\NotificationRepository;

class NotificationService
{
    private $repo;

    public function __construct()
    {
        $this->repo = new NotificationRepository();
    }

    /** Notifica a un estudiante resolviendo su user_id. */
    public function toStudent($studentId, $title, $message, $type = 'info', $url = null, $icon = null)
    {
        try {
            $userId = Database::scalar('SELECT user_id FROM students WHERE id = ?', array((int) $studentId));
            if ($userId) {
                $this->repo->create((int) $userId, $title, $message, $type, $url, $icon);
            }
        } catch (\Exception $e) {
            Logger::error('No se pudo crear la notificacion', array('msg' => $e->getMessage()));
        }
    }

    public function toUser($userId, $title, $message, $type = 'info', $url = null, $icon = null)
    {
        try {
            $this->repo->create((int) $userId, $title, $message, $type, $url, $icon);
        } catch (\Exception $e) {
            Logger::error('No se pudo crear la notificacion', array('msg' => $e->getMessage()));
        }
    }

    public function forUser($userId, $limit = 15)
    {
        return $this->repo->forUser($userId, $limit);
    }

    public function unreadCount($userId)
    {
        return $this->repo->unreadCount($userId);
    }

    public function markAllRead($userId)
    {
        return $this->repo->markAllRead($userId);
    }
}
