<?php
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Repositories\AcademicRepository;
use App\Repositories\AuditRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\PointsRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\RankingRepository;
use App\Services\SettingsService;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $dashboard = new DashboardRepository();
        $ranking = new RankingRepository();
        $period = (new AcademicRepository())->currentPeriod();

        $this->view('admin/dashboard', array(
            'title'         => 'Tablero administrativo',
            'counters'      => $dashboard->adminCounters(),
            'pointsTotals'  => (new PointsRepository())->totals(),
            'levelsDone'    => $dashboard->levelsCompleted(),
            'participation' => $dashboard->participationByCourse($period ? (int) $period['id'] : null),
            'attemptsPerDay' => $dashboard->attemptsPerDay(14),
            'subjectAverages' => $ranking->subjectAverages(),
            'courseAverages'  => $ranking->courseAverages(),
            'hardest'       => (new QuestionRepository())->statistics(array(), 5, 'error'),
            'easiest'       => (new QuestionRepository())->statistics(array(), 5, 'acierto'),
            'recent'        => (new AuditRepository())->recent(10),
            'period'        => $period,
            // El analisis con IA es opcional: el sistema no depende de el.
            'aiEnabled'     => SettingsService::bool('ai_dashboard_enabled', false),
        ));
    }
}
