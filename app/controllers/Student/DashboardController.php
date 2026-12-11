<?php
namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Repositories\AssignmentRepository;
use App\Repositories\AttemptRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\StudentRepository;
use App\Services\NotificationService;
use App\Services\QuizService;
use App\Services\RankingService;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $studentId = Auth::studentId();
        $this->authorize($studentId !== null);

        // Cierre perezoso de intentos vencidos del propio estudiante.
        (new QuizService())->closeExpiredAttempts(10);

        $students   = new StudentRepository();
        $dashboard  = new DashboardRepository();
        $attempts   = new AttemptRepository();
        $ranking    = new RankingService();

        $enrollment = $students->currentEnrollment($studentId);
        $summary    = $dashboard->studentSummary($studentId);
        $subjects   = (new AssignmentRepository())->forStudent($studentId);

        $this->view('student/dashboard', array(
            'title'      => 'Mi tablero',
            'summary'    => $summary,
            'enrollment' => $enrollment,
            'subjects'   => $subjects,
            'history'    => $attempts->historyForStudent($studentId, 5),
            'ranking'    => $ranking->enabled() && $enrollment
                ? $ranking->top('general', array('course_id' => $enrollment['course_id']))
                : array(),
            'position'   => $enrollment ? $ranking->positionInCourse($studentId, $enrollment['course_id']) : null,
        ));
    }

    public function subjects(Request $request)
    {
        $studentId = Auth::studentId();
        $this->authorize($studentId !== null);

        $this->view('student/subjects', array(
            'title'    => 'Mis materias',
            'subjects' => (new AssignmentRepository())->forStudent($studentId),
        ));
    }

    public function notifications(Request $request)
    {
        $service = new NotificationService();
        $items = $service->forUser(Auth::id(), 30);
        $service->markAllRead(Auth::id());

        $this->view('student/notifications', array(
            'title' => 'Notificaciones',
            'items' => $items,
        ));
    }
}
