<?php
namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Repositories\StudentRepository;
use App\Services\RankingService;

class RankingController extends Controller
{
    public function index(Request $request)
    {
        $studentId = Auth::studentId();
        $ranking = new RankingService();

        if (!$ranking->enabled()) {
            $this->abort(403, 'El ranking se encuentra deshabilitado.');
        }

        $enrollment = (new StudentRepository())->currentEnrollment($studentId);
        $courseId = $enrollment ? (int) $enrollment['course_id'] : null;
        $scope = $request->query('scope', 'curso');

        $filters = array();
        if (in_array($scope, array('curso', 'semanal', 'mensual'), true) && $courseId) {
            $filters['course_id'] = $courseId;
        }

        $this->view('student/ranking', array(
            'title'    => 'Ranking',
            'scope'    => $scope,
            'top'      => $ranking->top($scope === 'curso' ? 'general' : $scope, $filters),
            'position' => $courseId ? $ranking->positionInCourse($studentId, $courseId) : null,
            'course'   => $enrollment,
        ));
    }
}
