<?php
/** Centro de reportes institucionales. */
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\AcademicRepository;
use App\Repositories\AttemptRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\RankingRepository;
use App\Services\AuditService;
use App\Services\RankingService;
use App\Services\ReportService;
use App\Services\SettingsService;

class ReportController extends Controller
{
    /** Definicion de cada reporte disponible. */
    private function definitions()
    {
        return array(
            'calificaciones-curso' => array(
                'title'   => 'Calificaciones por curso',
                'headers' => array('Curso', 'Materia', 'Nivel', 'Estudiante', 'Calificacion', 'Puntos', 'Fecha'),
                'columns' => array('curso', 'materia', 'nivel', 'estudiante', 'calificacion', 'puntos', 'fecha'),
            ),
            'ranking' => array(
                'title'   => 'Ranking general',
                'headers' => array('Puesto', 'Estudiante', 'Curso', 'Puntos'),
                'columns' => array('puesto', 'estudiante', 'curso', 'puntos'),
            ),
            'puntos' => array(
                'title'   => 'Historial de puntos',
                'headers' => array('Fecha', 'Estudiante', 'Curso', 'Movimiento', 'Concepto', 'Origen', 'Saldo'),
                'columns' => array('fecha', 'estudiante', 'curso', 'movimiento', 'concepto', 'origen', 'saldo'),
            ),
            'canjes' => array(
                'title'   => 'Canjes realizados',
                'headers' => array('Fecha', 'Estudiante', 'Curso', 'Recompensa', 'Puntos', 'Estado'),
                'columns' => array('fecha', 'estudiante', 'curso', 'recompensa', 'puntos', 'estado'),
            ),
            'sin-participacion' => array(
                'title'   => 'Estudiantes sin participacion',
                'headers' => array('Estudiante', 'Curso'),
                'columns' => array('estudiante', 'curso'),
            ),
            'preguntas-error' => array(
                'title'   => 'Preguntas con mayor porcentaje de error',
                'headers' => array('Materia', 'Pregunta', 'Dificultad', 'Respondidas', 'Aciertos', '% acierto'),
                'columns' => array('materia', 'pregunta', 'dificultad', 'respondidas', 'aciertos', 'porcentaje'),
            ),
            'rendimiento-docente' => array(
                'title'   => 'Rendimiento por docente',
                'headers' => array('Docente', 'Curso', 'Materia', 'Intentos', 'Promedio'),
                'columns' => array('docente', 'curso', 'materia', 'intentos', 'promedio'),
            ),
        );
    }

    public function index(Request $request)
    {
        $this->view('admin/reports', array(
            'title'   => 'Reportes',
            'reports' => $this->definitions(),
            'courses' => (new AcademicRepository())->courses(),
            'periods' => (new AcademicRepository())->periods(),
        ));
    }

    public function show(Request $request)
    {
        $key = $request->param('key');
        $definitions = $this->definitions();
        $this->authorize(isset($definitions[$key]), 'El reporte solicitado no existe.');

        $rows = $this->data($key, $request);
        $format = $request->query('formato');

        if ($format === 'csv' || $format === 'excel' || $format === 'pdf') {
            AuditService::log('exportar', 'reportes', 'Reporte ' . $key . ' (' . $format . ')');
            $service = new ReportService();
            $definition = $definitions[$key];

            if ($format === 'pdf') {
                $html = $service->toPrintableHtml($definition['title'], $definition['headers'], $rows,
                    $definition['columns'], SettingsService::get('institution_name', ''));
                Response::download($html, $key . '-' . date('Ymd') . '.html', 'text/html');
                return;
            }
            $csv = $service->toCsv($definition['headers'], $rows, $definition['columns']);
            Response::download($csv, $key . '-' . date('Ymd') . '.csv');
            return;
        }

        $this->view('admin/report-view', array(
            'title'      => $definitions[$key]['title'],
            'definition' => $definitions[$key],
            'reportKey'  => $key,
            'rows'       => $rows,
            'courses'    => (new AcademicRepository())->courses(),
        ));
    }

    private function data($key, Request $request)
    {
        $courseId = (int) $request->query('curso', 0);
        $limit = 2000;

        switch ($key) {
            case 'calificaciones-curso':
                $filters = array('course_id' => $courseId ?: null);
                $result = (new AttemptRepository())->gradesPanel($filters, $limit, 0);
                $rows = array();
                foreach ($result['rows'] as $row) {
                    $rows[] = array(
                        'curso'        => $row['course_name'],
                        'materia'      => $row['subject_name'],
                        'nivel'        => $row['level_name'],
                        'estudiante'   => $row['last_name'] . ' ' . $row['first_name'],
                        'calificacion' => number_format((float) $row['score'], 2, '.', ''),
                        'puntos'       => $row['points_earned'],
                        'fecha'        => $row['finished_at'],
                    );
                }
                return $rows;

            case 'ranking':
                $rows = array();
                foreach ((new RankingService())->top('general', array('course_id' => $courseId ?: null), 100) as $item) {
                    $rows[] = array(
                        'puesto'     => $item['position'],
                        'estudiante' => $item['name'],
                        'curso'      => $item['course_name'],
                        'puntos'     => $item['points'],
                    );
                }
                return $rows;

            case 'puntos':
                return Database::select(
                    'SELECT pt.created_at AS fecha, CONCAT(u.last_name," ",u.first_name) AS estudiante,
                            c.display_name AS curso, pt.amount AS movimiento, pt.concept AS concepto,
                            pt.source AS origen, pt.balance_after AS saldo
                     FROM points_transactions pt
                     INNER JOIN students st ON st.id = pt.student_id
                     INNER JOIN users u ON u.id = st.user_id
                     LEFT JOIN student_enrollments e ON e.student_id = st.id AND e.status = "activo"
                     LEFT JOIN courses c ON c.id = e.course_id
                     ' . ($courseId ? 'WHERE e.course_id = ' . (int) $courseId : '') . '
                     ORDER BY pt.id DESC LIMIT ' . $limit
                );

            case 'canjes':
                return Database::select(
                    'SELECT r.requested_at AS fecha, CONCAT(u.last_name," ",u.first_name) AS estudiante,
                            c.display_name AS curso, r.reward_name AS recompensa,
                            r.price_points AS puntos, r.status AS estado
                     FROM reward_redemptions r
                     INNER JOIN students st ON st.id = r.student_id
                     INNER JOIN users u ON u.id = st.user_id
                     LEFT JOIN student_enrollments e ON e.student_id = st.id AND e.status = "activo"
                     LEFT JOIN courses c ON c.id = e.course_id
                     ORDER BY r.id DESC LIMIT ' . $limit
                );

            case 'sin-participacion':
                $rows = array();
                foreach ((new DashboardRepository())->studentsWithoutActivity(500) as $row) {
                    $rows[] = array(
                        'estudiante' => $row['last_name'] . ' ' . $row['first_name'],
                        'curso'      => $row['course_name'],
                    );
                }
                return $rows;

            case 'preguntas-error':
                $rows = array();
                foreach ((new QuestionRepository())->statistics(array(), 100, 'error') as $row) {
                    $rows[] = array(
                        'materia'     => $row['subject_name'],
                        'pregunta'    => mb_substr($row['statement'], 0, 120),
                        'dificultad'  => $row['difficulty'],
                        'respondidas' => $row['times_answered'],
                        'aciertos'    => $row['correct_answers'],
                        'porcentaje'  => $row['success_rate'] . '%',
                    );
                }
                return $rows;

            case 'rendimiento-docente':
                return Database::select(
                    'SELECT CONCAT(u.last_name," ",u.first_name) AS docente, c.display_name AS curso,
                            s.name AS materia, COUNT(sa.id) AS intentos, ROUND(AVG(sa.score),2) AS promedio
                     FROM teacher_assignments ta
                     INNER JOIN teachers t ON t.id = ta.teacher_id
                     INNER JOIN users u ON u.id = t.user_id
                     INNER JOIN courses c ON c.id = ta.course_id
                     INNER JOIN subjects s ON s.id = ta.subject_id
                     LEFT JOIN subject_cards sc ON sc.teacher_assignment_id = ta.id
                     LEFT JOIN levels l ON l.subject_card_id = sc.id
                     LEFT JOIN student_attempts sa ON sa.level_id = l.id AND sa.status IN ("completado","expirado")
                     WHERE ta.status = "activo"
                     GROUP BY ta.id, u.last_name, u.first_name, c.display_name, s.name
                     ORDER BY promedio DESC'
                );
        }
        return array();
    }
}
