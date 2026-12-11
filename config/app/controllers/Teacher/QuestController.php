<?php
/**
 * Panel docente de misiones de EduJuego World.
 *
 * El controlador es delgado a proposito: traduce la peticion, llama al
 * servicio y muestra el resultado. Ninguna regla de negocio ni
 * comprobacion de permisos vive aqui: eso esta en QuestService, que es
 * quien valida propiedad, ciclos, fechas y publicacion.
 */
namespace App\Controllers\Teacher;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Services\QuestService;

class QuestController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $service = new QuestService();

        $this->view('teacher/quests', array(
            'title'  => 'Misiones de EduJuego World',
            'quests' => $service->listForTeacher($this->teacherId(), $this->isSupervisor()),
        ));
    }

    public function create(Request $request)
    {
        $service = new QuestService();

        $this->view('teacher/quest-form', array(
            'title'   => 'Nueva mision',
            'quest'   => null,
            'options' => $service->formOptions($this->teacherId(), null, $this->isSupervisor()),
            'errors'  => array(),
        ));
    }

    public function store(Request $request)
    {
        try {
            $questId = (new QuestService())->save(
                $this->input($request),
                $this->teacherId(),
                Auth::id(),
                null,
                $this->isSupervisor()
            );
            $this->success('Mision creada como borrador. Revisala y publicala cuando este lista.',
                '/docente/mision/' . $questId);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/misiones/nueva');
        }
    }

    public function edit(Request $request)
    {
        $questId = $request->paramInt('id');
        $service = new QuestService();

        try {
            $quest = $service->findOwned($questId, $this->teacherId(), $this->isSupervisor());
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/misiones');
            return;
        }

        $this->view('teacher/quest-form', array(
            'title'   => 'Editar mision',
            'quest'   => $quest,
            'options' => $service->formOptions($this->teacherId(), $questId, $this->isSupervisor()),
            'errors'  => $service->publishErrors($quest),
        ));
    }

    public function update(Request $request)
    {
        $questId = $request->paramInt('id');

        try {
            (new QuestService())->save(
                $this->input($request),
                $this->teacherId(),
                Auth::id(),
                $questId,
                $this->isSupervisor()
            );
            $this->success('Mision actualizada.', '/docente/mision/' . $questId);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/mision/' . $questId);
        }
    }

    public function publish(Request $request)
    {
        $questId = $request->paramInt('id');

        try {
            (new QuestService())->publish($questId, $this->teacherId(), $this->isSupervisor());
            $this->success('Mision publicada. Ya aparece en EduJuego World.', '/docente/misiones');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/mision/' . $questId);
        }
    }

    public function deactivate(Request $request)
    {
        $questId = $request->paramInt('id');

        try {
            $usage = (new QuestService())->deactivate($questId, $this->teacherId(), $this->isSupervisor());
            $completed = $usage ? (int) $usage['completed'] : 0;

            $this->success('Mision desactivada. Ya no aparece en el mundo.'
                . ($completed ? ' Los ' . $completed . ' estudiante(s) que la completaron conservan su progreso y su recompensa.' : ''),
                '/docente/misiones');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/misiones');
        }
    }

    public function toDraft(Request $request)
    {
        $questId = $request->paramInt('id');

        try {
            (new QuestService())->toDraft($questId, $this->teacherId(), $this->isSupervisor());
            $this->success('Mision devuelta a borrador.', '/docente/mision/' . $questId);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/misiones');
        }
    }

    /** Como la vera el estudiante, sin ejecutar la evaluacion. */
    public function preview(Request $request)
    {
        $questId = $request->paramInt('id');

        try {
            $data = (new QuestService())->preview($questId, $this->teacherId(), $this->isSupervisor());
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/misiones');
            return;
        }

        $this->view('teacher/quest-preview', array(
            'title'  => 'Vista previa',
            'quest'  => $data['quest'],
            'npc'    => $data['npc'],
            'badge'  => $data['badge'],
            'errors' => $data['errors'],
        ), 'layouts/blank');
    }

    /**
     * Datos del formulario. Se toman TODOS del request y se validan en
     * el servicio: aqui no se decide nada, ni siquiera el nivel.
     */
    private function input(Request $request)
    {
        return array(
            'title'             => $request->input('title'),
            'summary'           => $request->input('summary'),
            'description'       => $request->input('description'),
            'level_id'          => $request->int('level_id'),
            'npc_id'            => $request->int('npc_id'),
            'type'              => $request->input('type', 'principal'),
            'difficulty'        => $request->input('difficulty', 'media'),
            'bonus_points'      => $request->int('bonus_points'),
            'badge_code'        => $request->input('badge_code'),
            'min_score_percent' => $request->input('min_score_percent'),
            'requires_quest_id' => $request->int('requires_quest_id'),
            'starts_at'         => $request->input('starts_at'),
            'ends_at'           => $request->input('ends_at'),
            'sort_order'        => $request->int('sort_order'),
        );
    }
}
