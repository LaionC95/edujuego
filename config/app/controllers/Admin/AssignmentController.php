<?php
/** Distributivo: curso + materia + docente + periodo. */
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Repositories\AcademicRepository;
use App\Repositories\AssignmentRepository;
use App\Repositories\SubjectRepository;
use App\Repositories\TeacherRepository;
use App\Services\AuditService;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $academic = new AcademicRepository();
        $current = $academic->currentPeriod();
        $periodId = (int) $request->query('periodo', $current ? (int) $current['id'] : 0);

        $this->view('admin/assignments', array(
            'title'       => 'Distributivo',
            'assignments' => (new AssignmentRepository())->listDetailed(array('period_id' => $periodId ?: null)),
            'teachers'    => (new TeacherRepository())->listActive(),
            'subjects'    => (new SubjectRepository())->listAll(true),
            'courses'     => $academic->courses(),
            'periods'     => $academic->periods(),
            'periodId'    => $periodId,
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('teacher_id', 'El docente')
            ->required('course_id', 'El curso')
            ->required('subject_id', 'La materia')
            ->required('academic_period_id', 'El periodo');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/distributivo');
            return;
        }

        $repo = new AssignmentRepository();
        $courseId = $request->int('course_id');
        $subjectId = $request->int('subject_id');
        $periodId = $request->int('academic_period_id');

        // Regla de negocio: una materia por curso y periodo tiene un solo
        // docente responsable (respaldada por un indice UNIQUE).
        if ($repo->exists($courseId, $subjectId, $periodId)) {
            $this->error('Esa combinacion de curso, materia y periodo ya esta asignada.', '/admin/distributivo');
            return;
        }

        $id = $repo->insert(array(
            'teacher_id'         => $request->int('teacher_id'),
            'course_id'          => $courseId,
            'subject_id'         => $subjectId,
            'academic_period_id' => $periodId,
            'status'             => 'activo',
        ));

        AuditService::log('crear', 'distributivo', 'Asignacion #' . $id, 'teacher_assignment', $id);
        $this->success('Asignacion creada.', '/admin/distributivo?periodo=' . $periodId);
    }

    public function update(Request $request)
    {
        $id = $request->paramInt('id');
        $repo = new AssignmentRepository();
        $assignment = $repo->find($id);
        $this->authorize($assignment !== null, 'La asignacion no existe.');

        $courseId = $request->int('course_id', (int) $assignment['course_id']);
        $subjectId = $request->int('subject_id', (int) $assignment['subject_id']);
        $periodId = $request->int('academic_period_id', (int) $assignment['academic_period_id']);

        if ($repo->exists($courseId, $subjectId, $periodId, $id)) {
            $this->error('Esa combinacion ya esta asignada a otro docente.', '/admin/distributivo');
            return;
        }

        $repo->update($id, array(
            'teacher_id'         => $request->int('teacher_id', (int) $assignment['teacher_id']),
            'course_id'          => $courseId,
            'subject_id'         => $subjectId,
            'academic_period_id' => $periodId,
            'status'             => $request->input('status', $assignment['status']),
        ));

        AuditService::log('editar', 'distributivo', 'Asignacion #' . $id, 'teacher_assignment', $id);
        $this->success('Asignacion actualizada.', '/admin/distributivo');
    }

    public function destroy(Request $request)
    {
        $id = $request->paramInt('id');
        (new AssignmentRepository())->softDelete($id);
        AuditService::log('eliminar', 'distributivo', 'Asignacion #' . $id, 'teacher_assignment', $id);
        $this->success('Asignacion eliminada.', '/admin/distributivo');
    }
}
