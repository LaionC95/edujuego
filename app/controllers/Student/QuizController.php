<?php
/**
 * Flujo de evaluacion del estudiante.
 * Ninguna decision (tiempo, correccion, puntos) se delega al navegador.
 */
namespace App\Controllers\Student;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Repositories\AttemptRepository;
use App\Repositories\CardRepository;
use App\Repositories\LevelRepository;
use App\Services\QuizService;

class QuizController extends Controller
{
    /** Cartilla: lista de niveles con su estado de bloqueo. */
    public function card(Request $request)
    {
        $studentId = Auth::studentId();
        $cardId = $request->paramInt('id');

        $cards = new CardRepository();
        $card = $cards->findDetailed($cardId);
        if (!$card || $card['status'] !== 'activo') {
            $this->abort(404, 'La cartilla no existe.');
        }

        $levels = new LevelRepository();
        $quiz = new QuizService();
        $rows = $levels->forStudent($cardId, $studentId);

        $prepared = array();
        foreach ($rows as $row) {
            $row['subject_card_id'] = $cardId;
            list($unlocked, $reason) = $quiz->isLevelUnlocked($studentId, $row);
            $row['unlocked'] = $unlocked;
            $row['lock_reason'] = $reason;
            $row['attempts_left'] = (int) $row['attempts_allowed'] === 0
                ? null
                : max(0, (int) $row['attempts_allowed'] - (int) $row['attempts_done']);
            $prepared[] = $row;
        }

        // Verificacion de acceso: la cartilla debe pertenecer a su curso.
        if ($prepared) {
            $quiz->assertStudentCanAccessLevel($studentId, array(
                'id' => $prepared[0]['id'], 'status' => $prepared[0]['status'], 'closes_at' => null,
            ));
        }

        $this->view('student/card', array(
            'title'  => $card['name'],
            'card'   => $card,
            'levels' => $prepared,
        ));
    }

    /** Pantalla de confirmacion antes de iniciar el nivel. */
    public function levelDetail(Request $request)
    {
        $studentId = Auth::studentId();
        $levelId = $request->paramInt('id');

        $levels = new LevelRepository();
        $level = $levels->findDetailed($levelId);
        if (!$level) {
            $this->abort(404, 'El nivel no existe.');
        }

        $quiz = new QuizService();
        $quiz->assertStudentCanAccessLevel($studentId, $level);
        list($unlocked, $reason) = $quiz->isLevelUnlocked($studentId, $level);

        $attempts = new AttemptRepository();
        $done = $attempts->countFinished($studentId, $levelId);
        $inProgress = $attempts->inProgressFor($studentId, $levelId);
        $result = $attempts->levelResult($studentId, $levelId);

        $this->view('student/level', array(
            'title'      => $level['name'],
            'level'      => $level,
            'unlocked'   => $unlocked,
            'lockReason' => $reason,
            'poolSize'   => $levels->poolCount($levelId),
            'attemptsDone' => $done,
            'attemptsLeft' => (int) $level['attempts_allowed'] === 0 ? null : max(0, (int) $level['attempts_allowed'] - $done),
            'inProgress' => $inProgress,
            'result'     => $result,
            'history'    => $attempts->finishedAttempts($studentId, $levelId),
        ));
    }

    /** Crea (o retoma) el intento y redirige a la pantalla de preguntas. */
    public function start(Request $request)
    {
        $studentId = Auth::studentId();
        $levelId = $request->paramInt('id');
        try {
            $attemptId = (new QuizService())->startAttempt($studentId, $levelId);
            $this->redirect('/estudiante/intento/' . $attemptId);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/estudiante/nivel/' . $levelId);
        }
    }

    /** Pantalla de preguntas. */
    public function play(Request $request)
    {
        $studentId = Auth::studentId();
        $attemptId = $request->paramInt('id');

        $quiz = new QuizService();
        $state = $quiz->attemptState($attemptId, $studentId);

        if ($state['attempt']['status'] !== 'en_progreso') {
            $this->redirect('/estudiante/resultado/' . $attemptId);
        }

        $level = (new LevelRepository())->findDetailed($state['attempt']['level_id']);

        $this->view('student/play', array(
            'title'     => $level['name'],
            'level'     => $level,
            'attempt'   => $state['attempt'],
            'questions' => $state['questions'],
            'remaining' => $state['remaining'],
        ), 'layouts/quiz');
    }

    /** Endpoint AJAX: registra una respuesta. */
    public function answer(Request $request)
    {
        $studentId = Auth::studentId();
        $attemptId = $request->paramInt('id');

        try {
            $result = (new QuizService())->answer(
                $attemptId,
                $studentId,
                $request->int('position'),
                (string) $request->input('option'),
                $request->input('response_ms')
            );
            $result['ok'] = true;
            $this->json($result);
        } catch (AppException $e) {
            $this->json(array('ok' => false, 'error' => $e->getMessage(), 'code' => $e->getStatusCode()), $e->getStatusCode());
        }
    }

    /** Endpoint AJAX: tiempo restante segun el servidor. */
    public function heartbeat(Request $request)
    {
        $studentId = Auth::studentId();
        $attemptId = $request->paramInt('id');
        try {
            $state = (new QuizService())->attemptState($attemptId, $studentId);
            $this->json(array(
                'ok'        => true,
                'remaining' => $state['remaining'],
                'status'    => $state['attempt']['status'],
                'answered'  => $state['answered'],
            ));
        } catch (AppException $e) {
            $this->json(array('ok' => false, 'error' => $e->getMessage()), $e->getStatusCode());
        }
    }

    public function finish(Request $request)
    {
        $studentId = Auth::studentId();
        $attemptId = $request->paramInt('id');

        $attempt = (new AttemptRepository())->findOwned($attemptId, $studentId);
        if (!$attempt) {
            $this->abort(403, 'Este intento no te pertenece.');
        }

        $quiz = new QuizService();
        $status = strtotime($attempt['expires_at']) <= time() ? 'expirado' : 'completado';
        $quiz->finalizeAttempt($attemptId, $status);

        if ($request->wantsJson()) {
            $this->json(array('ok' => true, 'redirect' => '/estudiante/resultado/' . $attemptId));
            return;
        }
        $this->redirect('/estudiante/resultado/' . $attemptId);
    }

    public function result(Request $request)
    {
        $studentId = Auth::studentId();
        $attemptId = $request->paramInt('id');

        $data = (new QuizService())->attemptResult($attemptId, $studentId);

        $this->view('student/result', array(
            'title'   => 'Resultado',
            'attempt' => $data['attempt'],
            'answers' => $data['answers'],
        ));
    }

    public function results(Request $request)
    {
        $studentId = Auth::studentId();
        $this->view('student/results', array(
            'title'   => 'Mis resultados',
            'history' => (new AttemptRepository())->historyForStudent($studentId, 50),
        ));
    }
}
