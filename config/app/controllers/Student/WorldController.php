<?php
/**
 * EduJuego World: pantalla del mundo y API de sincronizacion.
 *
 * Todos los endpoints identifican al jugador con Auth::studentId().
 * El identificador NUNCA se acepta desde el cliente.
 */
namespace App\Controllers\Student;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\QuestService;
use App\Services\SettingsService;
use App\Services\WorldService;

class WorldController extends Controller
{
    /** Pantalla del mundo (pantalla completa, sin el chrome habitual). */
    public function index(Request $request)
    {
        if (!SettingsService::bool('world_enabled', true)) {
            $this->error('EduJuego World no esta disponible en este momento.', '/estudiante');
            return;
        }

        $this->view('student/world', array(
            'title' => 'EduJuego World',
        ), 'layouts/world');
    }

    // ---------------------------------------------------------------
    // API
    // ---------------------------------------------------------------

    public function bootstrap(Request $request)
    {
        try {
            $data = (new WorldService())->bootstrap(Auth::studentId());
            $this->json(array('ok' => true) + $data);
        } catch (AppException $e) {
            $this->json(array('ok' => false, 'error' => $e->getMessage()), 403);
        }
    }

    /**
     * Sincronizacion de posicion. Es el endpoint mas caliente del
     * modulo: se invoca varias veces por segundo y por jugador, asi que
     * responde lo minimo indispensable.
     */
    public function sync(Request $request)
    {
        // La identidad ya se resolvio en los middlewares (Auth) y el
        // token CSRF ya se valido. A partir de aqui no se escribe nada
        // en la sesion, asi que se suelta el bloqueo del archivo: sin
        // esto, el sondeo del mundo dejaria en espera a cualquier otra
        // pestana de EduJuego del mismo estudiante.
        $studentId = Auth::studentId();
        Session::releaseLock();

        try {
            $result = (new WorldService())->sync($studentId, array(
                'x'     => $request->input('x', 0),
                'y'     => $request->input('y', 0),
                'z'     => $request->input('z', 0),
                'rot'   => $request->input('rot', 0),
                'state' => $request->input('state', 'idle'),
            ));
            $this->json(array('ok' => true) + $result);
        } catch (AppException $e) {
            $this->json(array('ok' => false, 'error' => $e->getMessage(), 'code' => $e->getCode()),
                $e->getCode() === 409 ? 409 : 400);
        }
    }

    public function say(Request $request)
    {
        $studentId = Auth::studentId();
        Session::releaseLock();

        try {
            $result = (new WorldService())->say(
                $studentId,
                $request->int('phrase_id'),
                $request->input('x', 0),
                $request->input('z', 0)
            );
            $this->json(array('ok' => true) + $result);
        } catch (AppException $e) {
            $this->json(array('ok' => false, 'error' => $e->getMessage()), 429);
        }
    }

    public function profile(Request $request)
    {
        $studentId = Auth::studentId();
        Session::releaseLock();
        $this->json(array('ok' => true, 'player' => (new WorldService())->profile($studentId)));
    }

    // ---------------------------------------------------------------
    // Misiones
    // ---------------------------------------------------------------

    /** Lista completa con el estado ya resuelto en el servidor. */
    public function quests(Request $request)
    {
        $studentId = Auth::studentId();
        Session::releaseLock();

        $service = new QuestService();
        $this->json(array(
            'ok'     => true,
            'quests' => $service->forStudent($studentId),
            'npcs'   => $service->npcs(),
        ));
    }

    /**
     * Aceptar una mision.
     *
     * No entrega nada: solo registra que el estudiante la tomo. La
     * recompensa depende del resultado que calcule el motor academico.
     */
    public function acceptQuest(Request $request)
    {
        $studentId = Auth::studentId();
        Session::releaseLock();

        try {
            $quest = (new QuestService())->accept($studentId, $request->paramInt('id'));
            $this->json(array('ok' => true, 'quest' => $quest));
        } catch (AppException $e) {
            $this->json(array('ok' => false, 'error' => $e->getMessage()), 400);
        }
    }

    /**
     * Revisar una mision al volver de la evaluacion.
     *
     * El cliente NO afirma haberla completado: pide que se revise. El
     * servidor lee el resultado del motor academico y decide.
     */
    public function claimQuest(Request $request)
    {
        $studentId = Auth::studentId();
        Session::releaseLock();

        try {
            $result = (new QuestService())->claim($studentId, $request->paramInt('id'));
            $this->json(array('ok' => true) + $result);
        } catch (AppException $e) {
            $this->json(array('ok' => false, 'error' => $e->getMessage()), 400);
        }
    }

    /**
     * Salida del mundo. Se invoca con sendBeacon al cerrar la pestana,
     * que no puede enviar cabeceras personalizadas: por eso esta ruta
     * no exige CSRF y se limita a borrar la propia presencia, sin
     * aceptar ningun parametro del cliente.
     */
    public function leave(Request $request)
    {
        $studentId = Auth::studentId();
        Session::releaseLock();
        (new WorldService())->leave($studentId);
        $this->json(array('ok' => true));
    }
}
