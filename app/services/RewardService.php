<?php
/**
 * Tienda y canjes. Todo el canje ocurre en UNA transaccion:
 * verificar saldo -> verificar stock -> crear canje -> descontar puntos
 * -> actualizar stock. Si algo falla, rollback completo.
 */
namespace App\Services;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Database;
use App\Repositories\RewardRepository;

class RewardService
{
    private $rewards;
    private $points;

    public function __construct()
    {
        $this->rewards = new RewardRepository();
        $this->points  = new PointsService();
    }

    public function available()
    {
        return $this->rewards->listAvailable();
    }

    /**
     * @param string $idempotencyKey token unico del formulario: si el
     *        estudiante recarga o hace doble click, el segundo intento
     *        choca con el indice UNIQUE y no genera un canje adicional.
     */
    public function redeem($studentId, $rewardId, $idempotencyKey)
    {
        if (!SettingsService::bool('store_enabled', true)) {
            throw new AppException('La tienda se encuentra deshabilitada.', 403);
        }
        if (!$idempotencyKey || strlen($idempotencyKey) < 16) {
            throw new AppException('Solicitud invalida. Recarga la pagina e intenta nuevamente.', 400);
        }

        return Database::transaction(function () use ($studentId, $rewardId, $idempotencyKey) {
            // Bloqueo de la recompensa: evita sobreventa con concurrencia.
            $reward = $this->rewards->lockReward($rewardId);
            if (!$reward || $reward['status'] !== 'activo') {
                throw new AppException('La recompensa no esta disponible.', 404);
            }
            if ((int) $reward['unlimited_stock'] === 0 && (int) $reward['stock'] <= 0) {
                throw new AppException('Esta recompensa se agoto.', 409);
            }
            if ((int) $reward['max_per_student'] > 0) {
                $already = $this->rewards->countRedemptionsByStudent($studentId, $rewardId);
                if ($already >= (int) $reward['max_per_student']) {
                    throw new AppException('Ya alcanzaste el limite de canjes de esta recompensa.', 409);
                }
            }

            $balance = $this->points->balance($studentId);
            if ($balance < (int) $reward['price_points']) {
                throw new AppException('No tienes suficientes puntos para este canje.', 409);
            }

            $status = SettingsService::bool('store_requires_approval', true) ? 'pendiente' : 'aprobado';

            try {
                $redemptionId = $this->rewards->createRedemption(array(
                    'student_id'      => $studentId,
                    'reward_id'       => $rewardId,
                    'price_points'    => (int) $reward['price_points'],
                    'reward_name'     => $reward['name'],
                    'status'          => $status,
                    'idempotency_key' => $idempotencyKey,
                ));
            } catch (\PDOException $e) {
                if ($e->getCode() === '23000') {
                    throw new AppException('Este canje ya fue registrado.', 409);
                }
                throw $e;
            }

            if ((int) $reward['unlimited_stock'] === 0) {
                $updated = $this->rewards->decreaseStock($rewardId);
                if ($updated === 0) {
                    throw new AppException('Esta recompensa se agoto mientras confirmabas el canje.', 409);
                }
            }

            // El descuento de puntos comparte la transaccion: nunca se
            // descuentan puntos sin que exista el canje, ni viceversa.
            $this->points->record(
                $studentId,
                -1 * (int) $reward['price_points'],
                'canje',
                'Canje: ' . $reward['name'],
                'redemption',
                $redemptionId
            );

            AuditService::log('canje', 'tienda',
                'Canje de "' . $reward['name'] . '" por ' . $reward['price_points'] . ' puntos',
                'redemption', $redemptionId);

            $notifier = new NotificationService();
            $notifier->toStudent($studentId, 'Canje registrado',
                'Solicitaste "' . $reward['name'] . '". Estado: ' . $status . '.',
                'info', '/estudiante/tienda', 'fa-gift');

            return $redemptionId;
        });
    }

    /** Cambio de estado del canje por parte del administrador. */
    public function updateStatus($redemptionId, $newStatus, $notes = null)
    {
        $allowed = array('pendiente', 'aprobado', 'entregado', 'cancelado');
        if (!in_array($newStatus, $allowed, true)) {
            throw new AppException('Estado de canje no valido.');
        }

        return Database::transaction(function () use ($redemptionId, $newStatus, $notes) {
            $redemption = $this->rewards->lockRedemption($redemptionId);
            if (!$redemption) {
                throw new AppException('El canje no existe.', 404);
            }
            if ($redemption['status'] === $newStatus) {
                return true;
            }
            if ($redemption['status'] === 'entregado' && $newStatus !== 'cancelado') {
                throw new AppException('Un canje entregado ya no puede modificarse.', 409);
            }

            // La cancelacion devuelve puntos y stock mediante un movimiento
            // nuevo: los movimientos historicos jamas se modifican.
            if ($newStatus === 'cancelado' && $redemption['status'] !== 'cancelado') {
                $this->points->record(
                    (int) $redemption['student_id'],
                    (int) $redemption['price_points'],
                    'reverso',
                    'Devolucion por cancelacion: ' . $redemption['reward_name'],
                    'redemption_reversal',
                    (int) $redemption['id']
                );
                $this->rewards->increaseStock((int) $redemption['reward_id']);
            }

            $this->rewards->updateRedemptionStatus($redemptionId, $newStatus, Auth::id(), $notes);

            AuditService::log('actualizar_canje', 'tienda',
                'Canje #' . $redemptionId . ' -> ' . $newStatus, 'redemption', $redemptionId);

            $notifier = new NotificationService();
            $messages = array(
                'aprobado'  => 'Tu canje fue aprobado.',
                'entregado' => 'Tu recompensa fue entregada.',
                'cancelado' => 'Tu canje fue cancelado y los puntos fueron devueltos.',
                'pendiente' => 'Tu canje volvio a estado pendiente.',
            );
            $notifier->toStudent((int) $redemption['student_id'], 'Actualizacion de canje',
                $redemption['reward_name'] . ': ' . $messages[$newStatus], 'info', '/estudiante/tienda', 'fa-gift');

            return true;
        });
    }
}
