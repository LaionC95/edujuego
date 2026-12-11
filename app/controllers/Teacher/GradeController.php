<?php
/** Panel de calificaciones y exportaciones del docente. */
namespace App\Controllers\Teacher;

use App\Core\Auth;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\AcademicRepository;
use App\Repositories\AttemptRepository;
use App\Repositories\CardRepository;
use App\Repositories\LevelRepository;
use App\Services\AuditService;
use App\Services\ReportService;
use App\Services\SettingsService;

class GradeController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $page = Paginator::resolve($request);
        $perPage = 25;

        $result = (new AttemptRepository())->gradesPanel($filters, $perPage, ($page - 1) * $perPage);

        $this->view('teacher/grades', array(
            'title'     => 'Calificaciones',
            'paginator' => new Paginator($result['rows'], $result['total'], $page, $perPage, $_GET),
            'filters'   => $filters,
            'courses'   => (new AcademicRepository())->courses(),
            'levels'    => (new LevelRepository())->forTeacher($this->teacherId()),
            'cards'     => (new CardRepository())->forTeacher($this->teacherId()),
        ));
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $format = $request->query('formato', 'csv');

        // Se exporta exactamente el alcance permitido al usuario.
        $result = (new AttemptRepository())->gradesPanel($filters, 5000, 0);
        $rows = array();
        foreach ($result['rows'] as $row) {
            $rows[] = array(
                'estudiante'   => $row['last_name'] . ' ' . $row['first_name'],
                'curso'        => $row['course_name'],
                'materia'      => $row['subject_name'],
                'nivel'        => $row['level_name'],
                'intento'      => $row['attempt_number'],
                'calificacion' => number_format((float) $row['score'], 2, '.', ''),
                'sobre'        => number_format((float) $row['max_score'], 2, '.', ''),
                'puntos'       => $row['points_earned'],
                'correctas'    => $row['correct_count'],
                'incorrectas'  => $row['incorrect_count'],
                'sin_responder' => $row['unanswered_count'],
                'tiempo'       => format_seconds($row['time_used_seconds']),
                'estado'       => $row['status'],
                'fecha'        => $row['finished_at'],
            );
        }

        $headers = array('Estudiante', 'Curso', 'Materia', 'Nivel', 'Intento', 'Calificacion', 'Sobre',
                         'Puntos', 'Correctas', 'Incorrectas', 'Sin responder', 'Tiempo', 'Estado', 'Fecha');
        $columns = array('estudiante', 'curso', 'materia', 'nivel', 'intento', 'calificacion', 'sobre',
                         'puntos', 'correctas', 'incorrectas', 'sin_responder', 'tiempo', 'estado', 'fecha');

        AuditService::log('exportar', 'calificaciones', 'Exportacion (' . $format . ') de ' . count($rows) . ' registros');

        $report = new ReportService();
        if ($format === 'pdf') {
            $html = $report->toPrintableHtml('Reporte de calificaciones', $headers, $rows, $columns,
                SettingsService::get('institution_name', ''));
            Response::download($html, 'calificaciones-' . date('Ymd-His') . '.html', 'text/html');
            return;
        }

        $csv = $report->toCsv($headers, $rows, $columns);
        $extension = $format === 'excel' ? 'csv' : 'csv';
        Response::download($csv, 'calificaciones-' . date('Ymd-His') . '.' . $extension, 'text/csv');
    }

    public function attempt(Request $request)
    {
        $attemptId = $request->paramInt('id');
        $attempts = new AttemptRepository();
        $attempt = $attempts->findDetailed($attemptId);
        $this->authorize($attempt !== null, 'El intento no existe.');

        if (!$this->isSupervisor()) {
            $level = $this->assertOwnsLevel((int) $attempt['level_id']);
        }

        $this->view('teacher/attempt-detail', array(
            'title'   => 'Detalle del intento',
            'attempt' => $attempt,
            'answers' => $attempts->answers($attemptId),
        ));
    }

    private function filters(Request $request)
    {
        $filters = array(
            'course_id'      => (int) $request->query('curso', 0),
            'level_id'       => (int) $request->query('nivel', 0),
            'subject_id'     => (int) $request->query('materia', 0),
            'period_id'      => (int) $request->query('periodo', 0),
            'student_search' => $request->query('estudiante'),
            'date_from'      => $request->query('desde'),
            'date_to'        => $request->query('hasta'),
            'sort'           => $request->query('orden', 'finished_at'),
            'dir'            => $request->query('dir', 'desc'),
        );
        // Alcance obligatorio: el docente solo ve su distributivo.
        if (!$this->isSupervisor()) {
            $filters['teacher_id'] = $this->teacherId();
        }
        return $filters;
    }
}
