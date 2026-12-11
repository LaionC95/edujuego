<?php
/**
 * Motor de evaluacion. Concentra las reglas criticas del sistema:
 *  - El tiempo SIEMPRE se calcula en el servidor (expires_at).
 *  - Las preguntas del intento se congelan al iniciarlo (snapshot).
 *  - Una pregunta no puede responderse dos veces (UNIQUE + INSERT IGNORE).
 *  - Un intento cerrado no se puede modificar.
 *  - Los puntos se acreditan una sola vez por intento (idempotencia).
 */
namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Security;
use App\Repositories\AttemptRepository;
use App\Repositories\LevelRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\StudentRepository;

class QuizService
{
    private $attempts;
    private $levels;
    private $questions;
    private $students;
    private $scoring;

    public function __construct()
    {
        $this->attempts  = new AttemptRepository();
        $this->levels    = new LevelRepository();
        $this->questions = new QuestionRepository();
        $this->students  = new StudentRepository();
        $this->scoring   = new ScoringService();
    }

    // =================================================================
    // AUTORIZACION
    // =================================================================

    /**
     * El estudiante solo accede a niveles de las materias asignadas a su
     * curso. Se valida SIEMPRE en el backend, nunca ocultando botones.
     */
    public function assertStudentCanAccessLevel($studentId, array $level)
    {
        $allowed = Database::scalar(
            'SELECT COUNT(*)
             FROM student_enrollments e
             INNER JOIN teacher_assignments ta ON ta.course_id = e.course_id AND ta.status = "activo"
             INNER JOIN subject_cards sc ON sc.teacher_assignment_id = ta.id AND sc.status = "activo"
             INNER JOIN levels l ON l.subject_card_id = sc.id
             WHERE e.student_id = ? AND e.status = "activo" AND l.id = ?',
            array((int) $studentId, (int) $level['id']),
            0
        );
        if ((int) $allowed === 0) {
            throw new AppException('Este nivel no corresponde a tus materias.', 403);
        }
        if (!in_array($level['status'], array('publicado', 'activo'), true)) {
            throw new AppException('Este nivel todavia no esta disponible.', 403);
        }
        if (!empty($level['closes_at']) && strtotime($level['closes_at']) < time()) {
            throw new AppException('El plazo para resolver este nivel ya finalizo.', 403);
        }
        return true;
    }

    /** Reglas de desbloqueo configuradas por el docente. */
    public function isLevelUnlocked($studentId, array $level)
    {
        if ($level['unlock_mode'] === 'libre' || (int) $level['is_tutorial'] === 1) {
            return array(true, null);
        }

        $requiredId = $level['requires_level_id'];
        if (!$requiredId) {
            // Secuencial sin nivel explicito: el inmediato anterior de la cartilla.
            $previous = Database::selectOne(
                'SELECT id, name FROM levels
                 WHERE subject_card_id = ? AND status IN ("publicado","activo")
                   AND (sort_order < ? OR (sort_order = ? AND id < ?))
                 ORDER BY sort_order DESC, id DESC LIMIT 1',
                array((int) $level['subject_card_id'], (int) $level['sort_order'],
                      (int) $level['sort_order'], (int) $level['id'])
            );
            if (!$previous) {
                return array(true, null);
            }
            $requiredId = $previous['id'];
        }

        $result = $this->attempts->levelResult($studentId, $requiredId);
        $requiredName = Database::scalar('SELECT name FROM levels WHERE id = ?', array((int) $requiredId), 'anterior');

        if (!$result || (int) $result['completed'] !== 1) {
            return array(false, 'Debes completar "' . $requiredName . '" para desbloquear este nivel.');
        }
        if ($level['unlock_mode'] === 'calificacion_minima'
            && (float) $result['score'] < (float) $level['min_score_to_unlock']) {
            return array(false, 'Necesitas al menos ' . number_format((float) $level['min_score_to_unlock'], 2)
                . ' en "' . $requiredName . '" para desbloquear este nivel.');
        }
        return array(true, null);
    }

    // =================================================================
    // INICIO DE INTENTO
    // =================================================================

    /**
     * Devuelve el intento en progreso o crea uno nuevo. Toda la creacion
     * (intento + snapshots) ocurre dentro de una unica transaccion.
     */
    public function startAttempt($studentId, $levelId)
    {
        $level = $this->levels->findDetailed($levelId);
        if (!$level) {
            throw new AppException('El nivel no existe.', 404);
        }

        $this->assertStudentCanAccessLevel($studentId, $level);

        list($unlocked, $reason) = $this->isLevelUnlocked($studentId, $level);
        if (!$unlocked) {
            throw new AppException($reason, 403);
        }

        // Si hay un intento abierto se retoma (no se crea otro).
        $open = $this->attempts->inProgressFor($studentId, $levelId);
        if ($open) {
            if (strtotime($open['expires_at']) <= time()) {
                $this->finalizeAttempt($open['id'], 'expirado');
                $open = null;
            } else {
                return (int) $open['id'];
            }
        }

        $used = $this->attempts->countFinished($studentId, $levelId);
        $allowed = (int) $level['attempts_allowed'];
        if ($allowed > 0 && $used >= $allowed) {
            throw new AppException('Ya utilizaste los ' . $allowed . ' intento(s) permitidos en este nivel.', 403);
        }

        $pool = $this->pickQuestions($level);
        if (!$pool) {
            throw new AppException('Este nivel aun no tiene preguntas disponibles. Avisa a tu docente.', 409);
        }

        $enrollment = $this->students->currentEnrollment($studentId);
        $attemptNumber = $this->attempts->nextAttemptNumber($studentId, $levelId);
        $now = time();

        return Database::transaction(function () use ($level, $studentId, $levelId, $pool, $enrollment, $attemptNumber, $now) {
            $attemptId = $this->attempts->create(array(
                'student_id'         => $studentId,
                'level_id'           => $levelId,
                'attempt_number'     => $attemptNumber,
                'course_id'          => $enrollment ? (int) $enrollment['course_id'] : null,
                'academic_period_id' => $level['academic_period_id'],
                'subject_id'         => $level['subject_id'],
                'started_at'         => date('Y-m-d H:i:s', $now),
                'expires_at'         => date('Y-m-d H:i:s', $now + (int) $level['time_limit_seconds']),
                'time_limit_seconds' => (int) $level['time_limit_seconds'],
                'total_questions'    => count($pool),
                'max_score'          => $level['max_score'],
                'ip_address'         => Security::clientIp(),
            ));

            $position = 1;
            foreach ($pool as $question) {
                $options = $this->questions->options($question['id']);
                if ((int) $level['randomize_options'] === 1) {
                    shuffle($options);
                }

                $correctLabel = null;
                $snapshotOptions = array();
                foreach ($options as $option) {
                    if ((int) $option['is_correct'] === 1) {
                        $correctLabel = $option['label'];
                    }
                    $snapshotOptions[] = array(
                        'label' => $option['label'],
                        'text'  => $option['option_text'],
                        'image' => $option['image_path'],
                    );
                }
                if ($correctLabel === null) {
                    // Pregunta mal configurada: se omite en lugar de calificar mal.
                    continue;
                }

                $this->attempts->addSnapshot($attemptId, array(
                    'question_id'      => $question['id'],
                    'question_version' => $question['version'],
                    'position'         => $position,
                    'statement'        => $question['statement'],
                    'options'          => json_encode($snapshotOptions, JSON_UNESCAPED_UNICODE),
                    'correct'          => $correctLabel,
                    'explanation'      => $question['explanation'],
                    'image_path'       => $question['image_path'],
                    'points'           => isset($question['effective_points']) ? $question['effective_points'] : $question['points'],
                    'type_code'        => 'opcion_multiple',
                ));
                $position++;
            }

            $realTotal = $position - 1;
            if ($realTotal === 0) {
                throw new AppException('Las preguntas de este nivel no estan configuradas correctamente.', 409);
            }
            Database::execute(
                'UPDATE student_attempts SET total_questions = ? WHERE id = ?',
                array($realTotal, $attemptId)
            );

            Database::execute(
                'UPDATE questions q
                 INNER JOIN attempt_questions aq ON aq.question_id = q.id
                 SET q.usage_count = q.usage_count + 1
                 WHERE aq.attempt_id = ?',
                array($attemptId)
            );

            AuditService::log('iniciar_intento', 'evaluacion',
                'Inicio del nivel ' . $level['name'], 'attempt', $attemptId,
                array('level_id' => $levelId, 'questions' => $realTotal));

            return $attemptId;
        });
    }

    /**
     * Selecciona las preguntas del intento. La seleccion aleatoria ocurre
     * en el SERVIDOR y queda registrada: recargar no cambia las preguntas.
     */
    private function pickQuestions(array $level)
    {
        $rows = Database::select(
            'SELECT q.id, q.statement, q.explanation, q.image_path, q.points, q.version,
                    lq.points_override, lq.sort_order
             FROM level_questions lq
             INNER JOIN questions q ON q.id = lq.question_id
             WHERE lq.level_id = ? AND q.status = "activo"
             ORDER BY lq.sort_order, lq.id',
            array((int) $level['id'])
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['effective_points'] = $row['points_override'] !== null
                ? (int) $row['points_override']
                : (int) $row['points'];
        }

        $needed = (int) $level['question_count'];
        if ($needed <= 0 || $needed >= count($rows)) {
            if ((int) $level['randomize_questions'] === 1) {
                shuffle($rows);
            }
            return $rows;
        }

        if ((int) $level['randomize_questions'] === 1) {
            // Muestreo sin repeticion: nunca se repite una pregunta.
            $keys = array_rand($rows, $needed);
            if (!is_array($keys)) {
                $keys = array($keys);
            }
            $selected = array();
            foreach ($keys as $key) {
                $selected[] = $rows[$key];
            }
            shuffle($selected);
            return $selected;
        }

        return array_slice($rows, 0, $needed);
    }

    // =================================================================
    // ESTADO DEL INTENTO
    // =================================================================

    /** Estado autoritativo del intento tal como lo ve el servidor. */
    public function attemptState($attemptId, $studentId)
    {
        $attempt = $this->attempts->findOwned($attemptId, $studentId);
        if (!$attempt) {
            throw new AppException('El intento no existe o no te pertenece.', 403);
        }

        $remaining = $this->remainingSeconds($attempt);
        if ($attempt['status'] === 'en_progreso' && $remaining <= 0) {
            $this->finalizeAttempt($attemptId, 'expirado');
            $attempt = $this->attempts->find($attemptId);
            $remaining = 0;
        }

        $snapshots = $this->attempts->snapshots($attemptId);
        $answered = array();
        foreach ($this->attempts->answeredPositions($attemptId) as $row) {
            $answered[(int) $row['position']] = $row['selected_value'];
        }

        $questions = array();
        foreach ($snapshots as $snapshot) {
            $options = json_decode($snapshot['snapshot_options'], true);
            $clean = array();
            foreach ((array) $options as $option) {
                // La respuesta correcta NUNCA viaja al navegador.
                $clean[] = array(
                    'label' => $option['label'],
                    'text'  => $option['text'],
                    'image' => isset($option['image']) ? $option['image'] : null,
                );
            }
            $position = (int) $snapshot['position'];
            $questions[] = array(
                'position'  => $position,
                'statement' => $snapshot['snapshot_statement'],
                'image'     => $snapshot['snapshot_image_path'],
                'points'    => (int) $snapshot['snapshot_points'],
                'options'   => $clean,
                'answered'  => array_key_exists($position, $answered),
                'selected'  => isset($answered[$position]) ? $answered[$position] : null,
            );
        }

        return array(
            'attempt'   => $attempt,
            'remaining' => $remaining,
            'questions' => $questions,
            'answered'  => count($answered),
            'total'     => count($questions),
        );
    }

    public function remainingSeconds(array $attempt)
    {
        return max(0, strtotime($attempt['expires_at']) - time());
    }

    // =================================================================
    // REGISTRO DE RESPUESTAS
    // =================================================================

    /**
     * Registra la respuesta de una pregunta. Devuelve el resultado para
     * retroalimentar al estudiante; la correccion la decide el servidor
     * comparando contra el snapshot, no contra datos enviados por el cliente.
     */
    public function answer($attemptId, $studentId, $position, $selectedLabel, $responseMs = null)
    {
        return Database::transaction(function () use ($attemptId, $studentId, $position, $selectedLabel, $responseMs) {
            $attempt = $this->attempts->findForUpdate($attemptId);
            if (!$attempt || (int) $attempt['student_id'] !== (int) $studentId) {
                throw new AppException('El intento no existe o no te pertenece.', 403);
            }
            if ($attempt['status'] !== 'en_progreso') {
                throw new AppException('Este intento ya esta cerrado.', 409);
            }

            // Validacion de tiempo en el servidor: el reloj del cliente
            // no interviene en ninguna decision.
            if (strtotime($attempt['expires_at']) <= time()) {
                $this->finalizeAttemptInternal($attemptId, 'expirado');
                throw new AppException('El tiempo del nivel termino.', 410);
            }

            $snapshot = $this->attempts->snapshotAt($attemptId, $position);
            if (!$snapshot) {
                throw new AppException('La pregunta indicada no pertenece a este intento.', 400);
            }

            // La opcion enviada debe existir dentro del snapshot.
            $options = json_decode($snapshot['snapshot_options'], true);
            $validLabels = array();
            foreach ((array) $options as $option) {
                $validLabels[] = $option['label'];
            }
            if (!in_array($selectedLabel, $validLabels, true)) {
                throw new AppException('La opcion seleccionada no es valida.', 400);
            }

            $isCorrect = ($selectedLabel === $snapshot['snapshot_correct']);
            $points = $isCorrect ? (int) $snapshot['snapshot_points'] : 0;

            $saved = $this->attempts->saveAnswer(
                $snapshot['id'], $attemptId, $studentId, $selectedLabel,
                $snapshot['snapshot_correct'], $isCorrect, $points, $responseMs
            );

            if (!$saved) {
                // Ya existia: se devuelve el resultado original sin duplicar puntos.
                $existing = Database::selectOne(
                    'SELECT * FROM student_answers WHERE attempt_question_id = ? LIMIT 1',
                    array((int) $snapshot['id'])
                );
                return array(
                    'duplicated' => true,
                    'correct'    => (int) $existing['is_correct'] === 1,
                    'points'     => (int) $existing['points_awarded'],
                    'selected'   => $existing['selected_value'],
                    'remaining'  => $this->remainingSeconds($attempt),
                );
            }

            $answeredCount = $this->attempts->countAnswered($attemptId);

            return array(
                'duplicated' => false,
                'correct'    => $isCorrect,
                'points'     => $points,
                'selected'   => $selectedLabel,
                'answered'   => $answeredCount,
                'total'      => (int) $attempt['total_questions'],
                'finished'   => $answeredCount >= (int) $attempt['total_questions'],
                'remaining'  => $this->remainingSeconds($attempt),
            );
        });
    }

    // =================================================================
    // CIERRE DEL INTENTO
    // =================================================================

    public function finalizeAttempt($attemptId, $status = 'completado')
    {
        return Database::transaction(function () use ($attemptId, $status) {
            return $this->finalizeAttemptInternal($attemptId, $status);
        });
    }

    /**
     * Cierre efectivo. Debe ejecutarse dentro de una transaccion.
     * Es idempotente: si el intento ya estaba cerrado, no recalcula ni
     * vuelve a acreditar puntos.
     */
    private function finalizeAttemptInternal($attemptId, $status)
    {
        $attempt = $this->attempts->findForUpdate($attemptId);
        if (!$attempt) {
            throw new AppException('El intento no existe.', 404);
        }
        if ($attempt['status'] !== 'en_progreso') {
            return $attempt; // Ya cerrado: nada que hacer.
        }

        $level = $this->levels->findDetailed($attempt['level_id']);
        $answers = $this->attempts->answers($attemptId);
        $summary = $this->scoring->summarize($answers, (int) $attempt['total_questions'], $attempt['max_score']);

        $startedAt = strtotime($attempt['started_at']);
        $expiresAt = strtotime($attempt['expires_at']);
        $finishTs  = min(time(), $expiresAt);
        $timeUsed  = max(0, $finishTs - $startedAt);

        $this->attempts->finalize($attemptId, array(
            'status'            => $status,
            'finished_at'       => date('Y-m-d H:i:s', $finishTs),
            'time_used_seconds' => $timeUsed,
            'correct_count'     => $summary['correct_count'],
            'incorrect_count'   => $summary['incorrect_count'],
            'unanswered_count'  => $summary['unanswered_count'],
            'score'             => $summary['score'],
            'points_earned'     => $summary['points_earned'],
        ));

        // Acreditacion de puntos: una sola vez por intento.
        if ($summary['points_earned'] > 0 && (int) $attempt['points_credited'] === 0) {
            $pointsService = new PointsService();
            $pointsService->record(
                (int) $attempt['student_id'],
                $summary['points_earned'],
                'quiz',
                'Nivel: ' . $level['name'],
                'attempt',
                (int) $attemptId,
                $attempt['academic_period_id']
            );
            $this->attempts->markPointsCredited($attemptId);
        }

        $this->refreshLevelResult((int) $attempt['student_id'], (int) $attempt['level_id'], $level);

        AuditService::log('finalizar_intento', 'evaluacion',
            'Cierre de intento (' . $status . ')', 'attempt', $attemptId,
            array('score' => $summary['score'], 'points' => $summary['points_earned']));

        $this->notifyResult((int) $attempt['student_id'], $level, $summary, $status);

        return $this->attempts->find($attemptId);
    }

    /** Recalcula el resultado consolidado segun la politica del nivel. */
    private function refreshLevelResult($studentId, $levelId, array $level)
    {
        $attempts = $this->attempts->finishedAttempts($studentId, $levelId);
        if (!$attempts) {
            return;
        }
        $best = $this->scoring->applyPolicy($attempts, $level['result_policy']);
        $firstCompleted = null;
        foreach ($attempts as $attempt) {
            if ($attempt['status'] === 'completado' || (float) $attempt['score'] > 0) {
                $firstCompleted = $attempt['finished_at'];
                break;
            }
        }

        $this->attempts->upsertLevelResult($studentId, $levelId, array(
            'best_attempt_id'    => (int) $best['id'],
            'score'              => $best['score'],
            'max_score'          => $best['max_score'],
            'points_earned'      => (int) $best['points_earned'],
            'attempts_used'      => count($attempts),
            'completed'          => 1,
            'first_completed_at' => $firstCompleted,
        ));
    }

    private function notifyResult($studentId, array $level, array $summary, $status)
    {
        $notifier = new NotificationService();
        $title = $status === 'expirado' ? 'Se acabo el tiempo' : 'Nivel completado';
        $message = 'Nivel "' . $level['name'] . '": calificacion ' . number_format($summary['score'], 2)
            . '/' . number_format($summary['max_score'], 2) . ' y ' . $summary['points_earned'] . ' puntos.';
        $notifier->toStudent($studentId, $title, $message,
            $status === 'expirado' ? 'warning' : 'success', '/estudiante/resultados', 'fa-flag-checkered');

        // Aviso de desbloqueo del siguiente nivel.
        $next = Database::selectOne(
            'SELECT id, name FROM levels
             WHERE subject_card_id = ? AND status IN ("publicado","activo") AND sort_order > ?
             ORDER BY sort_order ASC LIMIT 1',
            array((int) $level['subject_card_id'], (int) $level['sort_order'])
        );
        if ($next) {
            $nextLevel = $this->levels->findDetailed($next['id']);
            list($unlocked,) = $this->isLevelUnlocked($studentId, $nextLevel);
            if ($unlocked) {
                $notifier->toStudent($studentId, 'Nuevo nivel desbloqueado',
                    'Ya puedes ingresar a "' . $next['name'] . '".', 'info',
                    '/estudiante/nivel/' . (int) $next['id'], 'fa-unlock');
            }
        }
    }

    /**
     * Cierra intentos vencidos que quedaron abiertos (por ejemplo, si el
     * estudiante cerro el navegador). Se invoca de forma perezosa y puede
     * programarse como tarea del servidor.
     */
    public function closeExpiredAttempts($limit = 50)
    {
        $closed = 0;
        foreach ($this->attempts->expiredOpenAttempts($limit) as $attempt) {
            try {
                $this->finalizeAttempt($attempt['id'], 'expirado');
                $closed++;
            } catch (\Exception $e) {
                \App\Core\Logger::error('No se pudo cerrar intento vencido', array('id' => $attempt['id']));
            }
        }
        return $closed;
    }

    public function attemptResult($attemptId, $studentId = null)
    {
        $attempt = $this->attempts->findDetailed($attemptId);
        if (!$attempt) {
            throw new AppException('El intento no existe.', 404);
        }
        if ($studentId !== null && (int) $attempt['student_id'] !== (int) $studentId) {
            throw new AppException('Este resultado no te pertenece.', 403);
        }
        return array(
            'attempt' => $attempt,
            'answers' => $this->attempts->answers($attemptId),
        );
    }
}
