<?php
/**
 * Calculo de resultados. Separa de forma explicita:
 *   - CALIFICACION ACADEMICA: proporcion de aciertos sobre max_score.
 *   - PUNTOS GAMIFICADOS: suma de los puntos de cada pregunta acertada.
 * Ambos conceptos nunca se mezclan.
 */
namespace App\Services;

class ScoringService
{
    /**
     * @param array $answers  filas de student_answers del intento
     * @param int   $totalQuestions total de preguntas entregadas
     * @param float $maxScore calificacion maxima del nivel (ej. 10.00)
     */
    public function summarize(array $answers, $totalQuestions, $maxScore)
    {
        $correct = 0;
        $incorrect = 0;
        $points = 0;

        foreach ($answers as $answer) {
            if ((int) $answer['is_correct'] === 1) {
                $correct++;
                $points += (int) $answer['points_awarded'];
            } else {
                $incorrect++;
            }
        }

        $answered = $correct + $incorrect;
        $unanswered = max(0, (int) $totalQuestions - $answered);

        // Las preguntas no respondidas valen cero: cuentan en el denominador.
        $score = $totalQuestions > 0
            ? round(($correct / $totalQuestions) * (float) $maxScore, 2)
            : 0.00;

        return array(
            'correct_count'    => $correct,
            'incorrect_count'  => $incorrect,
            'unanswered_count' => $unanswered,
            'score'            => $score,
            'max_score'        => (float) $maxScore,
            'points_earned'    => $points,
        );
    }

    /**
     * Aplica la politica de resultados del nivel sobre todos los intentos.
     * Determina que intento representa al estudiante en ese nivel.
     */
    public function applyPolicy(array $attempts, $policy)
    {
        if (!$attempts) {
            return null;
        }
        $best = null;
        foreach ($attempts as $attempt) {
            if ($best === null) {
                $best = $attempt;
                continue;
            }
            switch ($policy) {
                case 'mayor_puntaje':
                    if ((int) $attempt['points_earned'] > (int) $best['points_earned']) {
                        $best = $attempt;
                    }
                    break;
                case 'ultimo_intento':
                    if ((int) $attempt['attempt_number'] > (int) $best['attempt_number']) {
                        $best = $attempt;
                    }
                    break;
                case 'mejor_calificacion':
                default:
                    if ((float) $attempt['score'] > (float) $best['score']) {
                        $best = $attempt;
                    }
                    break;
            }
        }
        return $best;
    }
}
