<?php
namespace App\Controllers\Student;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Security;
use App\Core\Session;
use App\Repositories\RewardRepository;
use App\Services\PointsService;
use App\Services\RewardService;
use App\Services\SettingsService;

class StoreController extends Controller
{
    public function index(Request $request)
    {
        $studentId = Auth::studentId();
        $rewards = new RewardRepository();

        // Token de un solo uso: evita duplicar el canje al recargar.
        $idempotencyKey = Security::randomToken(32);
        Session::set('_store_key', $idempotencyKey);

        $this->view('student/store', array(
            'title'       => 'Tienda',
            'rewards'     => $rewards->listAvailable(),
            'balance'     => (new PointsService())->balance($studentId),
            'redemptions' => $rewards->redemptionsByStudent($studentId),
            'storeKey'    => $idempotencyKey,
            'enabled'     => SettingsService::bool('store_enabled', true),
        ));
    }

    public function redeem(Request $request)
    {
        $studentId = Auth::studentId();
        $key = (string) $request->input('store_key');
        $sessionKey = Session::get('_store_key');

        try {
            if (!$sessionKey || !hash_equals($sessionKey, $key)) {
                throw new AppException('Solicitud expirada. Recarga la tienda e intenta nuevamente.', 400);
            }
            Session::forget('_store_key');

            (new RewardService())->redeem($studentId, $request->int('reward_id'), $key);
            $this->success('Canje registrado correctamente.', '/estudiante/tienda');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/estudiante/tienda');
        }
    }

    public function points(Request $request)
    {
        $studentId = Auth::studentId();
        $service = new PointsService();

        $this->view('student/points', array(
            'title'   => 'Mis puntos',
            'balance' => $service->balance($studentId),
            'history' => $service->history($studentId, 100),
        ));
    }
}
