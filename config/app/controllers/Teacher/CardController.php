<?php
namespace App\Controllers\Teacher;

use App\Core\Auth;
use App\Core\AppException;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Repositories\AssignmentRepository;
use App\Repositories\CardRepository;
use App\Services\AuditService;

class CardController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $teacherId = $this->teacherId();
        $this->view('teacher/cards', array(
            'title'       => 'Mis cartillas',
            'cards'       => (new CardRepository())->forTeacher($teacherId),
            'assignments' => (new AssignmentRepository())->forTeacher($teacherId),
        ));
    }

    public function store(Request $request)
    {
        $assignmentId = $request->int('teacher_assignment_id');
        $this->assertOwnsAssignment($assignmentId);

        $validator = Validator::make($request->all())
            ->required('name', 'El nombre')
            ->maxLength('name', 120, 'El nombre')
            ->maxLength('description', 400, 'La descripcion');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/docente/cartillas');
            return;
        }

        try {
            $image = Uploader::image($request->file('image'), 'subjects');
            $background = Uploader::image($request->file('background'), 'subjects');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/cartillas');
            return;
        }

        $cards = new CardRepository();
        $id = $cards->insert(array(
            'teacher_assignment_id' => $assignmentId,
            'name'            => $request->input('name'),
            'description'     => $request->input('description'),
            'icon'            => $request->input('icon'),
            'color'           => $request->input('color') ?: null,
            'image_path'      => $image,
            'background_path' => $background,
            'sort_order'      => $request->int('sort_order'),
            'status'          => $request->input('status', 'borrador'),
            'created_by'      => Auth::id(),
        ));

        AuditService::log('crear', 'cartillas', 'Cartilla "' . $request->input('name') . '"', 'subject_card', $id);
        $this->success('Cartilla creada.', '/docente/cartillas');
    }

    public function update(Request $request)
    {
        $cardId = $request->paramInt('id');
        $card = $this->assertOwnsCard($cardId);

        $data = array(
            'name'        => $request->input('name', $card['name']),
            'description' => $request->input('description'),
            'icon'        => $request->input('icon'),
            'color'       => $request->input('color') ?: null,
            'sort_order'  => $request->int('sort_order'),
            'status'      => $request->input('status', $card['status']),
        );

        // Reubicar la cartilla en otra combinacion de curso, materia y
        // periodo. Solo se permite hacia una asignacion propia: de lo
        // contrario un docente podria mover contenido al distributivo
        // de otro.
        $assignmentId = $request->int('teacher_assignment_id');
        if ($assignmentId && $assignmentId !== (int) $card['teacher_assignment_id']) {
            $this->assertOwnsAssignment($assignmentId);
            $data['teacher_assignment_id'] = $assignmentId;
        }

        try {
            $image = Uploader::image($request->file('image'), 'subjects');
            if ($image) {
                $data['image_path'] = $image;
            }
            $background = Uploader::image($request->file('background'), 'subjects');
            if ($background) {
                $data['background_path'] = $background;
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/cartillas');
            return;
        }

        (new CardRepository())->update($cardId, $data);

        $moved = isset($data['teacher_assignment_id']);
        AuditService::log('editar', 'cartillas', 'Cartilla #' . $cardId
            . ($moved ? ' (reubicada en la asignacion #' . $assignmentId . ')' : ''),
            'subject_card', $cardId,
            $moved ? array('asignacion_anterior' => $card['teacher_assignment_id']) : null);

        $this->success($moved
            ? 'Cartilla actualizada y reubicada. Los resultados ya registrados conservan su contexto original.'
            : 'Cartilla actualizada.', '/docente/cartillas');
    }

    public function destroy(Request $request)
    {
        $cardId = $request->paramInt('id');
        $this->assertOwnsCard($cardId);
        (new CardRepository())->softDelete($cardId);
        AuditService::log('eliminar', 'cartillas', 'Cartilla #' . $cardId, 'subject_card', $cardId);
        $this->success('Cartilla eliminada.', '/docente/cartillas');
    }
}
