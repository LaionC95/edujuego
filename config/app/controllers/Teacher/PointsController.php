<?php
/** Asignacion manual de puntos por parte del docente. */
namespace App\Controllers\Teacher;

use App\Core\AppException;
use App\Core\Request;
use App\Repositories\AcademicRepository;
use App\Repositories\StudentRepository;
use App\Services\PointsService;

class PointsController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $courseId = (int) $request->query('curso', 0);
        $students = new StudentRepository();

        $this->view('teacher/points', array(
            'title'    => 'Asignar puntos',
            'courses'  => (new AcademicRepository())->courses(),
            'courseId' => $courseId,
            'students' => $courseId ? $students->listByCourse($courseId) : array(),
        ));
    }

    public function award(Request $request)
    {
        $studentId = $request->int('student_id');
        $amount = $request->int('amount');
        $reason = trim((string) $request->input('reason'));
        $courseId = $request->int('course_id');

        try {
            $period = (new AcademicRepository())->currentPeriod();
            (new PointsService())->awardManual($studentId, $amount, $reason, $period ? (int) $period['id'] : null);
            $this->success('Puntos registrados correctamente.', '/docente/puntos?curso=' . $courseId);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/docente/puntos?curso=' . $courseId);
        }
    }

    public function history(Request $request)
    {
        $studentId = $request->paramInt('id');
        $service = new PointsService();

        $this->view('teacher/points-history', array(
            'title'   => 'Historial de puntos',
            'student' => (new StudentRepository())->findDetailed($studentId),
            'history' => $service->history($studentId, 100),
            'balance' => $service->balance($studentId),
        ));
    }
}
