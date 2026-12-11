<?php
/**
 * Base del area docente: resuelve el docente actual y centraliza las
 * verificaciones de pertenencia sobre el distributivo.
 */
namespace App\Controllers\Teacher;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\AssignmentRepository;
use App\Repositories\CardRepository;
use App\Repositories\LevelRepository;
use App\Repositories\TeacherRepository;

abstract class BaseTeacherController extends Controller
{
    protected function teacherId()
    {
        if (Auth::isTeacher()) {
            return Auth::teacherId();
        }
        // El administrador puede supervisar indicando ?docente=ID
        if (Auth::isAdmin()) {
            $id = isset($_GET['docente']) ? (int) $_GET['docente'] : 0;
            if ($id) {
                return $id;
            }
            $teachers = (new TeacherRepository())->listActive();
            return $teachers ? (int) $teachers[0]['id'] : null;
        }
        return null;
    }

    /** El administrador no queda limitado por el distributivo. */
    protected function isSupervisor()
    {
        return Auth::isAdmin();
    }

    protected function assertOwnsAssignment($assignmentId)
    {
        if ($this->isSupervisor()) {
            return true;
        }
        $ok = (new AssignmentRepository())->belongsToTeacher($assignmentId, $this->teacherId());
        $this->authorize($ok, 'Esta asignacion no pertenece a tu distributivo.');
        return true;
    }

    protected function assertOwnsCard($cardId)
    {
        $card = (new CardRepository())->findDetailed($cardId);
        $this->authorize($card !== null, 'La cartilla no existe.');
        if (!$this->isSupervisor()) {
            $this->authorize((int) $card['teacher_id'] === (int) $this->teacherId(),
                'Esta cartilla no pertenece a tu distributivo.');
        }
        return $card;
    }

    protected function assertOwnsLevel($levelId)
    {
        $level = (new LevelRepository())->findDetailed($levelId);
        $this->authorize($level !== null, 'El nivel no existe.');
        if (!$this->isSupervisor()) {
            $this->authorize((int) $level['teacher_id'] === (int) $this->teacherId(),
                'Este nivel no pertenece a tu distributivo.');
        }
        return $level;
    }

    /** Materias que el docente puede usar en el banco de preguntas. */
    protected function allowedSubjectIds()
    {
        $assignments = (new AssignmentRepository())->forTeacher($this->teacherId());
        $ids = array();
        foreach ($assignments as $assignment) {
            $ids[(int) $assignment['subject_id']] = (int) $assignment['subject_id'];
        }
        return array_values($ids);
    }
}
