<?php
namespace App\Controllers\Teacher;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Repositories\CardRepository;
use App\Repositories\LevelRepository;
use App\Repositories\QuestionRepository;
use App\Services\AuditService;

class LevelController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $teacherId = $this->teacherId();
        $cardId = (int) $request->query('cartilla', 0);

        $this->view('teacher/levels', array(
            'title'  => 'Niveles',
            'levels' => (new LevelRepository())->forTeacher($teacherId, $cardId ?: null),
            'cards'  => (new CardRepository())->forTeacher($teacherId),
            'cardId' => $cardId,
        ));
    }

    public function create(Request $request)
    {
        $cardId = (int) $request->query('cartilla', 0);
        $card = $cardId ? $this->assertOwnsCard($cardId) : null;

        $this->view('teacher/level-form', array(
            'title' => 'Nuevo nivel',
            'level' => null,
            'card'  => $card,
            'cards' => (new CardRepository())->forTeacher($this->teacherId()),
        ));
    }

    public function store(Request $request)
    {
        $cardId = $request->int('subject_card_id');
        $this->assertOwnsCard($cardId);

        $validator = $this->validate($request);
        if ($validator->fails()) {
            $this->error($validator->firstError(), '/docente/niveles/nuevo?cartilla=' . $cardId);
            return;
        }

        $levels = new LevelRepository();
        $data = $this->payload($request, $cardId);
        $data['created_by'] = Auth::id();
        $data['sort_order'] = $data['sort_order'] ?: ($levels->maxSortOrder($cardId) + 1);

        try {
            $image = Uploader::image($request->file('image'), 'levels');
            $background = Uploader::image($request->file('background'), 'levels');
            if ($image) {
                $data['image_path'] = $image;
            }
            if ($background) {
                $data['background_path'] = $background;
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/niveles');
            return;
        }

        $id = $levels->insert($data);
        AuditService::log('crear', 'niveles', 'Nivel "' . $data['name'] . '"', 'level', $id);
        $this->success('Nivel creado. Ahora asigna sus preguntas.', '/docente/nivel/' . $id . '/preguntas');
    }

    public function edit(Request $request)
    {
        $levelId = $request->paramInt('id');
        $level = $this->assertOwnsLevel($levelId);

        $this->view('teacher/level-form', array(
            'title' => 'Editar nivel',
            'level' => $level,
            'card'  => null,
            'cards' => (new CardRepository())->forTeacher($this->teacherId()),
        ));
    }

    public function update(Request $request)
    {
        $levelId = $request->paramInt('id');
        $level = $this->assertOwnsLevel($levelId);

        $validator = $this->validate($request);
        if ($validator->fails()) {
            $this->error($validator->firstError(), '/docente/nivel/' . $levelId . '/editar');
            return;
        }

        $data = $this->payload($request, (int) $level['subject_card_id']);
        unset($data['created_by']);

        try {
            $image = Uploader::image($request->file('image'), 'levels');
            $background = Uploader::image($request->file('background'), 'levels');
            if ($image) {
                $data['image_path'] = $image;
            }
            if ($background) {
                $data['background_path'] = $background;
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/nivel/' . $levelId . '/editar');
            return;
        }

        (new LevelRepository())->update($levelId, $data);
        AuditService::log('editar', 'niveles', 'Nivel #' . $levelId, 'level', $levelId,
            array('antes' => array('status' => $level['status'], 'time' => $level['time_limit_seconds'])));
        $this->success('Nivel actualizado.', '/docente/niveles');
    }

    public function publish(Request $request)
    {
        $levelId = $request->paramInt('id');
        $level = $this->assertOwnsLevel($levelId);
        $levels = new LevelRepository();

        $pool = $levels->poolCount($levelId);
        if ($pool < (int) $level['question_count']) {
            $this->error('El nivel necesita al menos ' . (int) $level['question_count']
                . ' preguntas activas asignadas (actualmente tiene ' . $pool . ').', '/docente/nivel/' . $levelId . '/preguntas');
            return;
        }

        $newStatus = in_array($level['status'], array('publicado', 'activo'), true) ? 'inactivo' : 'activo';
        $levels->update($levelId, array(
            'status'       => $newStatus,
            'published_at' => $newStatus === 'activo' ? date('Y-m-d H:i:s') : $level['published_at'],
        ));

        AuditService::log('publicar', 'niveles', 'Nivel #' . $levelId . ' -> ' . $newStatus, 'level', $levelId);
        $this->success($newStatus === 'activo' ? 'Nivel publicado.' : 'Nivel despublicado.', '/docente/niveles');
    }

    /** Duplica el nivel y su pool de preguntas (no duplica preguntas). */
    public function duplicate(Request $request)
    {
        $levelId = $request->paramInt('id');
        $level = $this->assertOwnsLevel($levelId);
        $levels = new LevelRepository();

        $newId = Database::transaction(function () use ($level, $levels, $levelId) {
            $copy = array(
                'subject_card_id' => $level['subject_card_id'],
                'name'            => mb_substr($level['name'] . ' (copia)', 0, 120),
                'description'     => $level['description'],
                'intro_content'   => $level['intro_content'],
                'background_path' => $level['background_path'],
                'image_path'      => $level['image_path'],
                'level_number'    => $level['level_number'],
                'is_tutorial'     => $level['is_tutorial'],
                'time_limit_seconds' => $level['time_limit_seconds'],
                'question_count'  => $level['question_count'],
                'max_score'       => $level['max_score'],
                'attempts_allowed' => $level['attempts_allowed'],
                'unlock_mode'     => $level['unlock_mode'],
                'min_score_to_unlock' => $level['min_score_to_unlock'],
                'result_policy'   => $level['result_policy'],
                'randomize_questions' => $level['randomize_questions'],
                'randomize_options'   => $level['randomize_options'],
                'show_explanations'   => $level['show_explanations'],
                'sort_order'      => $levels->maxSortOrder($level['subject_card_id']) + 1,
                'status'          => 'borrador',
                'created_by'      => Auth::id(),
            );
            $id = $levels->insert($copy);
            Database::execute(
                'INSERT INTO level_questions (level_id, question_id, points_override, sort_order)
                 SELECT ?, question_id, points_override, sort_order FROM level_questions WHERE level_id = ?',
                array($id, $levelId)
            );
            return $id;
        });

        AuditService::log('duplicar', 'niveles', 'Copia del nivel #' . $levelId, 'level', $newId);
        $this->success('Nivel duplicado como borrador.', '/docente/nivel/' . $newId . '/editar');
    }

    public function destroy(Request $request)
    {
        $levelId = $request->paramInt('id');
        $this->assertOwnsLevel($levelId);

        $attempts = (int) Database::scalar('SELECT COUNT(*) FROM student_attempts WHERE level_id = ?', array($levelId), 0);
        // Eliminacion logica: los intentos historicos deben conservarse.
        (new LevelRepository())->softDelete($levelId);

        AuditService::log('eliminar', 'niveles', 'Nivel #' . $levelId . ' (intentos: ' . $attempts . ')', 'level', $levelId);
        $this->success('Nivel eliminado. Los resultados historicos se conservan.', '/docente/niveles');
    }

    // ---------------- Asignacion de preguntas al nivel ----------------

    public function questions(Request $request)
    {
        $levelId = $request->paramInt('id');
        $level = $this->assertOwnsLevel($levelId);

        $questions = new QuestionRepository();
        $filters = array(
            'subject_id' => (int) $level['subject_id'],
            'search'     => $request->query('q'),
            'difficulty' => $request->query('dificultad'),
            'status'     => 'activo',
        );
        $available = $questions->paginate($filters, 100, 0);

        $this->view('teacher/level-questions', array(
            'title'     => 'Preguntas del nivel',
            'level'     => $level,
            'pool'      => (new LevelRepository())->poolQuestions($levelId),
            'available' => $available['rows'],
            'filters'   => $filters,
        ));
    }

    public function attachQuestion(Request $request)
    {
        $levelId = $request->paramInt('id');
        $this->assertOwnsLevel($levelId);

        $ids = $request->input('question_ids', array());
        if (!is_array($ids)) {
            $ids = array($ids);
        }
        $levels = new LevelRepository();
        $added = 0;
        foreach ($ids as $questionId) {
            $added += $levels->attachQuestion($levelId, (int) $questionId, $added + 1) ? 1 : 0;
        }
        AuditService::log('asignar_preguntas', 'niveles', $added . ' pregunta(s) al nivel #' . $levelId, 'level', $levelId);
        $this->success($added . ' pregunta(s) asignada(s).', '/docente/nivel/' . $levelId . '/preguntas');
    }

    public function detachQuestion(Request $request)
    {
        $levelId = $request->paramInt('id');
        $this->assertOwnsLevel($levelId);
        (new LevelRepository())->detachQuestion($levelId, $request->int('question_id'));
        $this->success('Pregunta retirada del nivel.', '/docente/nivel/' . $levelId . '/preguntas');
    }

    // ------------------------------ apoyo -----------------------------

    private function validate(Request $request)
    {
        return Validator::make($request->all())
            ->required('name', 'El nombre del nivel')
            ->maxLength('name', 120, 'El nombre')
            ->integer('time_limit_minutes', 'El tiempo limite', 1, 300)
            ->integer('question_count', 'La cantidad de preguntas', 1, 100)
            ->integer('attempts_allowed', 'Los intentos permitidos', 0, 50)
            ->decimal('max_score', 'La calificacion maxima', 1, 100)
            ->in('unlock_mode', array('libre', 'secuencial', 'calificacion_minima'), 'El modo de desbloqueo')
            ->in('result_policy', array('mejor_calificacion', 'mayor_puntaje', 'ultimo_intento'), 'La politica de resultados');
    }

    private function payload(Request $request, $cardId)
    {
        $closesAt = trim((string) $request->input('closes_at'));
        return array(
            'subject_card_id'     => $cardId,
            'name'                => $request->input('name'),
            'description'         => $request->input('description'),
            'intro_content'       => $request->input('intro_content'),
            'level_number'        => $request->int('level_number'),
            'is_tutorial'         => $request->bool('is_tutorial') ? 1 : 0,
            'time_limit_seconds'  => max(60, $request->int('time_limit_minutes', 10) * 60),
            'question_count'      => $request->int('question_count', 10),
            'max_score'           => (float) $request->input('max_score', 10),
            'attempts_allowed'    => $request->int('attempts_allowed', 1),
            'unlock_mode'         => $request->input('unlock_mode', 'secuencial'),
            'min_score_to_unlock' => (float) $request->input('min_score_to_unlock', 0),
            'result_policy'       => $request->input('result_policy', 'mejor_calificacion'),
            'randomize_questions' => $request->bool('randomize_questions') ? 1 : 0,
            'randomize_options'   => $request->bool('randomize_options') ? 1 : 0,
            'show_explanations'   => $request->bool('show_explanations') ? 1 : 0,
            'sort_order'          => $request->int('sort_order'),
            'status'              => $request->input('status', 'borrador'),
            'closes_at'           => $closesAt !== '' ? str_replace('T', ' ', $closesAt) . ':00' : null,
        );
    }
}
