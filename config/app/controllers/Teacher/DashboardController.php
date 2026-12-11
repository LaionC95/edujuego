<?php
namespace App\Controllers\Teacher;

use App\Core\Request;
use App\Repositories\AssignmentRepository;
use App\Repositories\AuditRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\RankingRepository;
use App\Services\RankingService;

class DashboardController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $teacherId = $this->teacherId();
        $this->authorize($teacherId !== null, 'No tienes un perfil docente asociado.');

        $assignments = (new AssignmentRepository())->forTeacher($teacherId);
        $counters = (new DashboardRepository())->teacherCounters($teacherId);
        $subjectIds = $this->allowedSubjectIds();

        $this->view('teacher/dashboard', array(
            'title'       => 'Tablero docente',
            'assignments' => $assignments,
            'counters'    => $counters,
            'hardest'     => $subjectIds ? (new QuestionRepository())->statistics($subjectIds, 5, 'error') : array(),
            'courseAverages' => (new RankingRepository())->courseAverages(),
            'ranking'     => (new RankingService())->top('general', array(), 5),
            'recent'      => (new AuditRepository())->recent(8),
        ));
    }
}
