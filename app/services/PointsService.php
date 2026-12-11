<?php
/**
 * Unico punto de entrada para mover puntos.
 * Reglas: todo movimiento es una transaccion del libro mayor, es
 * idempotente por (source, reference_type, reference_id) y actualiza
 * el saldo cacheado dentro de la misma transaccion SQL.
 */
namespace App\Services;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Database;
use App\Repositories\PointsRepository;

class PointsService
{
    private $points;

    public function __construct()
    {
        $this->points = new PointsRepository();
    }

    /**
     * Registra un movimiento. Debe invocarse DENTRO de una transaccion
     * cuando forma parte de una operacion mayor (canje, cierre de intento).
     *
     * @param int    $studentId
     * @param int    $amount        positivo acredita, negativo debita
     * @param string $source        quiz|manual|bonus|canje|ajuste|reverso
     * @param string $concept
     * @param string $referenceType
     * @param int    $referenceId
     * @return int|null id del movimiento, o null si ya existia (idempotencia)
     */
    public function record($studentId, $amount, $source, $concept, $referenceType = null, $referenceId = null, $periodId = null)
    {
        $amount = (int) $amount;
        if ($amount === 0) {
            return null;
        }

        $balanceRow = $this->points->lockBalance($studentId);
        $current = $balanceRow ? (int) $balanceRow['balance'] : 0;

        if ($referenceType !== null && $referenceId !== null
            && $this->points->referenceExists($source, $referenceType, $referenceId)) {
            return null; // Ya acreditado: no se duplica.
        }

        if ($amount < 0 && ($current + $amount) < 0) {
            throw new AppException('El estudiante no tiene puntos suficientes.');
        }

        $newBalance = $current + $amount;

        $id = $this->points->insertTransaction(array(
            'student_id'         => $studentId,
            'amount'             => $amount,
            'source'             => $source,
            'concept'            => $concept,
            'reference_type'     => $referenceType,
            'reference_id'       => $referenceId,
            'balance_after'      => $newBalance,
            'academic_period_id' => $periodId,
            'created_by_user_id' => Auth::id(),
        ));

        $this->points->updateBalance(
            $studentId,
            $newBalance,
            $amount > 0 ? $amount : 0,
            $amount < 0 ? -$amount : 0
        );

        return $id;
    }

    /** Asignacion manual por parte del docente o administrador. */
    public function awardManual($studentId, $amount, $reason, $periodId = null)
    {
        $amount = (int) $amount;
        if ($amount === 0) {
            throw new AppException('La cantidad de puntos debe ser distinta de cero.');
        }
        if (abs($amount) > 5000) {
            throw new AppException('La cantidad excede el maximo permitido por movimiento (5000).');
        }
        if (trim($reason) === '') {
            throw new AppException('Debes indicar el motivo de la asignacion.');
        }

        return Database::transaction(function () use ($studentId, $amount, $reason, $periodId) {
            $id = $this->points->insertTransaction(array(
                'student_id'         => $studentId,
                'amount'             => $amount,
                'source'             => 'manual',
                'concept'            => mb_substr($reason, 0, 180),
                'reference_type'     => 'manual',
                'reference_id'       => null,
                'balance_after'      => 0, // se corrige abajo
                'academic_period_id' => $periodId,
                'created_by_user_id' => Auth::id(),
            ));

            // Recalcula el saldo bajo bloqueo para evitar carreras.
            $balanceRow = $this->points->lockBalance($studentId);
            $current = $balanceRow ? (int) $balanceRow['balance'] : 0;
            $newBalance = $current + $amount;
            if ($newBalance < 0) {
                throw new AppException('El estudiante no tiene puntos suficientes para este descuento.');
            }

            Database::execute('UPDATE points_transactions SET balance_after = ? WHERE id = ?', array($newBalance, $id));
            $this->points->updateBalance($studentId, $newBalance, $amount > 0 ? $amount : 0, $amount < 0 ? -$amount : 0);

            AuditService::log('asignar_puntos', 'puntos',
                'Asignacion manual de ' . $amount . ' puntos: ' . $reason, 'student', $studentId,
                array('amount' => $amount, 'balance_after' => $newBalance));

            $notifier = new NotificationService();
            $notifier->toStudent(
                $studentId,
                $amount > 0 ? 'Ganaste ' . $amount . ' puntos' : 'Ajuste de ' . abs($amount) . ' puntos',
                $reason,
                $amount > 0 ? 'success' : 'warning',
                '/estudiante/puntos',
                'fa-coins'
            );

            return $id;
        });
    }

    public function balance($studentId)
    {
        return $this->points->balance($studentId);
    }

    /** Verificacion de integridad: saldo cacheado vs. libro mayor. */
    public function verifyBalance($studentId)
    {
        $cached = (int) $this->points->balance($studentId);
        $ledger = (int) $this->points->ledgerBalance($studentId);
        return array(
            'balance'    => $cached,
            'cached'     => $cached,
            'ledger'     => $ledger,
            // El saldo en cache SIEMPRE debe coincidir con el libro mayor.
            'consistent' => $cached === $ledger,
        );
    }

    public function history($studentId, $limit = 50, $offset = 0)
    {
        return $this->points->history($studentId, $limit, $offset);
    }

    public function countHistory($studentId)
    {
        return $this->points->countHistory($studentId);
    }
}
