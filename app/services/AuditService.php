<?php
/**
 * Registro de acciones relevantes. Se llama desde los servicios,
 * nunca desde las vistas.
 */
namespace App\Services;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Security;
use App\Repositories\AuditRepository;

class AuditService
{
    public static function log($action, $module, $description = null, $entityType = null, $entityId = null, array $meta = array())
    {
        try {
            $repo = new AuditRepository();
            $repo->log(array(
                'user_id'     => Auth::id(),
                'role_code'   => Auth::role(),
                'action'      => mb_substr($action, 0, 40),
                'module'      => mb_substr($module, 0, 40),
                'entity_type' => $entityType ? mb_substr($entityType, 0, 40) : null,
                'entity_id'   => $entityId !== null ? (int) $entityId : null,
                'description' => $description ? mb_substr($description, 0, 400) : null,
                'meta'        => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'  => Security::clientIp(),
                'user_agent'  => Security::userAgent(),
            ));
        } catch (\Exception $e) {
            // La auditoria nunca debe romper la operacion del usuario.
            Logger::error('No se pudo registrar auditoria', array('msg' => $e->getMessage()));
        }
    }

    /** Version para eventos sin sesion activa (por ejemplo, login fallido). */
    public static function logAnonymous($action, $module, $description, $userId = null, $roleCode = null)
    {
        try {
            $repo = new AuditRepository();
            $repo->log(array(
                'user_id'     => $userId,
                'role_code'   => $roleCode,
                'action'      => $action,
                'module'      => $module,
                'entity_type' => null,
                'entity_id'   => null,
                'description' => mb_substr($description, 0, 400),
                'meta'        => null,
                'ip_address'  => Security::clientIp(),
                'user_agent'  => Security::userAgent(),
            ));
        } catch (\Exception $e) {
            Logger::error('No se pudo registrar auditoria anonima', array('msg' => $e->getMessage()));
        }
    }
}
