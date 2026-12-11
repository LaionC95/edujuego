<?php
/** Banco de preguntas del docente (reutilizable entre niveles). */
namespace App\Controllers\Teacher;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Repositories\QuestionRepository;
use App\Repositories\SubjectRepository;
use App\Services\AuditService;

class QuestionController extends BaseTeacherController
{
    const LABELS = array('A', 'B', 'C', 'D');

    public function index(Request $request)
    {
        $questions = new QuestionRepository();
        $subjectIds = $this->isSupervisor() ? array() : $this->allowedSubjectIds();

        $filters = array(
            'subject_ids' => $subjectIds,
            'subject_id'  => (int) $request->query('materia', 0),
            'category_id' => (int) $request->query('categoria', 0),
            'difficulty'  => $request->query('dificultad'),
            'status'      => $request->query('estado'),
            'search'      => $request->query('q'),
        );

        $page = Paginator::resolve($request);
        $perPage = 20;
        $result = $questions->paginate($filters, $perPage, ($page - 1) * $perPage);

        $this->view('teacher/questions', array(
            'title'      => 'Banco de preguntas',
            'paginator'  => new Paginator($result['rows'], $result['total'], $page, $perPage, $_GET),
            'subjects'   => $this->subjectOptions(),
            'categories' => $questions->categories($filters['subject_id'] ?: null),
            'filters'    => $filters,
        ));
    }

    public function create(Request $request)
    {
        $this->view('teacher/question-form', array(
            'title'      => 'Nueva pregunta',
            'question'   => null,
            'options'    => array(),
            'subjects'   => $this->subjectOptions(),
            'categories' => (new QuestionRepository())->categories(),
            'types'      => (new QuestionRepository())->types(true),
        ));
    }

    public function store(Request $request)
    {
        try {
            $data = $this->validated($request);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/preguntas/nueva');
            return;
        }

        $questions = new QuestionRepository();
        $questionId = Database::transaction(function () use ($questions, $data) {
            $id = $questions->insert($data['question']);
            $questions->replaceOptions($id, $data['options']);
            return $id;
        });

        AuditService::log('crear', 'preguntas', 'Pregunta #' . $questionId, 'question', $questionId);
        $this->success('Pregunta creada.', '/docente/preguntas');
    }

    public function edit(Request $request)
    {
        $questionId = $request->paramInt('id');
        $questions = new QuestionRepository();
        $question = $questions->findDetailed($questionId);

        $this->authorize($question !== null, 'La pregunta no existe.');
        $this->assertSubjectAllowed((int) $question['subject_id']);

        $this->view('teacher/question-form', array(
            'title'      => 'Editar pregunta',
            'question'   => $question,
            'options'    => $questions->options($questionId),
            'subjects'   => $this->subjectOptions(),
            'categories' => $questions->categories((int) $question['subject_id']),
            'types'      => $questions->types(true),
        ));
    }

    public function update(Request $request)
    {
        $questionId = $request->paramInt('id');
        $questions = new QuestionRepository();
        $question = $questions->findDetailed($questionId);
        $this->authorize($question !== null, 'La pregunta no existe.');
        $this->assertSubjectAllowed((int) $question['subject_id']);

        try {
            $data = $this->validated($request, $question);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/pregunta/' . $questionId . '/editar');
            return;
        }

        Database::transaction(function () use ($questions, $questionId, $data) {
            $questions->update($questionId, $data['question']);
            $questions->replaceOptions($questionId, $data['options']);
            // La version cambia: los intentos historicos conservan su
            // snapshot y no se ven afectados por esta edicion.
            $questions->incrementVersion($questionId);
        });

        AuditService::log('editar', 'preguntas', 'Pregunta #' . $questionId, 'question', $questionId);
        $this->success('Pregunta actualizada. Los resultados historicos no cambian.', '/docente/preguntas');
    }

    public function duplicate(Request $request)
    {
        $questionId = $request->paramInt('id');
        $questions = new QuestionRepository();
        $question = $questions->findDetailed($questionId);
        $this->authorize($question !== null, 'La pregunta no existe.');
        $this->assertSubjectAllowed((int) $question['subject_id']);

        $options = $questions->options($questionId);
        $newId = Database::transaction(function () use ($questions, $question, $options) {
            $id = $questions->insert(array(
                'subject_id'       => $question['subject_id'],
                'category_id'      => $question['category_id'],
                'question_type_id' => $question['question_type_id'],
                'statement'        => mb_substr($question['statement'] . ' (copia)', 0, 1000),
                'image_path'       => $question['image_path'],
                'difficulty'       => $question['difficulty'],
                'points'           => $question['points'],
                'explanation'      => $question['explanation'],
                'tags'             => $question['tags'],
                'author_user_id'   => Auth::id(),
                'status'           => 'borrador',
            ));
            $copy = array();
            foreach ($options as $option) {
                $copy[] = array(
                    'label'      => $option['label'],
                    'text'       => $option['option_text'],
                    'is_correct' => (int) $option['is_correct'],
                );
            }
            $questions->replaceOptions($id, $copy);
            return $id;
        });

        AuditService::log('duplicar', 'preguntas', 'Copia de la pregunta #' . $questionId, 'question', $newId);
        $this->success('Pregunta duplicada como borrador.', '/docente/pregunta/' . $newId . '/editar');
    }

    public function toggle(Request $request)
    {
        $questionId = $request->paramInt('id');
        $questions = new QuestionRepository();
        $question = $questions->findDetailed($questionId);
        $this->authorize($question !== null, 'La pregunta no existe.');
        $this->assertSubjectAllowed((int) $question['subject_id']);

        $newStatus = $question['status'] === 'activo' ? 'inactivo' : 'activo';
        $questions->update($questionId, array('status' => $newStatus));
        AuditService::log('cambiar_estado', 'preguntas', 'Pregunta #' . $questionId . ' -> ' . $newStatus, 'question', $questionId);
        $this->success('Estado actualizado.', '/docente/preguntas');
    }

    public function destroy(Request $request)
    {
        $questionId = $request->paramInt('id');
        $questions = new QuestionRepository();
        $question = $questions->findDetailed($questionId);
        $this->authorize($question !== null, 'La pregunta no existe.');
        $this->assertSubjectAllowed((int) $question['subject_id']);

        $questions->softDelete($questionId);
        AuditService::log('eliminar', 'preguntas', 'Pregunta #' . $questionId, 'question', $questionId);
        $this->success('Pregunta eliminada logicamente.', '/docente/preguntas');
    }

    /** Vista previa tal como la vera el estudiante. */
    public function preview(Request $request)
    {
        $questionId = $request->paramInt('id');
        $questions = new QuestionRepository();
        $question = $questions->findDetailed($questionId);
        $this->authorize($question !== null, 'La pregunta no existe.');
        $this->assertSubjectAllowed((int) $question['subject_id']);

        $this->view('teacher/question-preview', array(
            'title'    => 'Vista previa',
            'question' => $question,
            'options'  => $questions->options($questionId),
        ), 'layouts/blank');
    }

    // ------------------------------ apoyo -----------------------------

    private function subjectOptions()
    {
        $subjects = (new SubjectRepository())->listAll(true);
        if ($this->isSupervisor()) {
            return $subjects;
        }
        $allowed = $this->allowedSubjectIds();
        $filtered = array();
        foreach ($subjects as $subject) {
            if (in_array((int) $subject['id'], $allowed, true)) {
                $filtered[] = $subject;
            }
        }
        return $filtered;
    }

    private function assertSubjectAllowed($subjectId)
    {
        if ($this->isSupervisor()) {
            return true;
        }
        $this->authorize(in_array((int) $subjectId, $this->allowedSubjectIds(), true),
            'Esta pregunta pertenece a una materia fuera de tu distributivo.');
        return true;
    }

    /** @throws AppException */
    private function validated(Request $request, array $existing = null)
    {
        $validator = Validator::make($request->all())
            ->required('statement', 'El enunciado')
            ->maxLength('statement', 1000, 'El enunciado')
            ->required('subject_id', 'La materia')
            ->integer('points', 'Los puntos', 0, 1000)
            ->in('difficulty', array('facil', 'media', 'dificil'), 'La dificultad');

        if ($validator->fails()) {
            throw new AppException($validator->firstError());
        }

        $subjectId = $request->int('subject_id');
        $this->assertSubjectAllowed($subjectId);

        $correct = strtoupper((string) $request->input('correct_option'));
        if (!in_array($correct, self::LABELS, true)) {
            throw new AppException('Debes indicar cual es la opcion correcta.');
        }

        $options = array();
        foreach (self::LABELS as $label) {
            $text = trim((string) $request->input('option_' . $label));
            if ($text === '') {
                throw new AppException('La opcion ' . $label . ' no puede estar vacia.');
            }
            $options[] = array(
                'label'      => $label,
                'text'       => mb_substr($text, 0, 500),
                'is_correct' => $label === $correct ? 1 : 0,
            );
        }

        $question = array(
            'subject_id'       => $subjectId,
            'category_id'      => $request->int('category_id') ?: null,
            'question_type_id' => 1,
            'statement'        => $request->input('statement'),
            'difficulty'       => $request->input('difficulty', 'media'),
            'points'           => $request->int('points', 10),
            'explanation'      => $request->input('explanation'),
            'tags'             => $request->input('tags'),
            'status'           => $request->input('status', 'activo'),
        );

        if ($existing === null) {
            $question['author_user_id'] = Auth::id();
        }

        $image = Uploader::image($request->file('image'), 'questions');
        if ($image) {
            $question['image_path'] = $image;
        }

        return array('question' => $question, 'options' => $options);
    }
}
