<?php
namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Core\Uploader;
use App\Core\Validator;
use App\Repositories\AcademicRepository;
use App\Repositories\StudentRepository;
use App\Repositories\UserRepository;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\ImportService;
use App\Services\PointsService;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $filters = array(
            'search'    => $request->query('q'),
            'course_id' => (int) $request->query('curso', 0),
            'status'    => $request->query('estado'),
        );
        $page = Paginator::resolve($request);
        $perPage = 25;

        $result = (new StudentRepository())->paginate($filters, $perPage, ($page - 1) * $perPage);

        $this->view('admin/students', array(
            'title'     => 'Estudiantes',
            'paginator' => new Paginator($result['rows'], $result['total'], $page, $perPage, $_GET),
            'courses'   => (new AcademicRepository())->courses(),
            'filters'   => $filters,
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('cedula', 'La cedula')
            ->cedula('cedula', 'La cedula')
            ->required('first_name', 'Los nombres')
            ->required('last_name', 'Los apellidos')
            ->required('course_id', 'El curso');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/estudiantes');
            return;
        }

        $users = new UserRepository();
        $cedula = $request->input('cedula');
        if ($users->cedulaExists($cedula)) {
            $this->error('Ya existe un usuario con esa cedula.', '/admin/estudiantes');
            return;
        }

        $year = (new AcademicRepository())->currentYear();
        if (!$year) {
            $this->error('Debes configurar un anio lectivo vigente.', '/admin/anios');
            return;
        }

        try {
            $studentId = Database::transaction(function () use ($request, $users, $cedula, $year) {
                $userId = $users->insert(array(
                    'cedula'        => $cedula,
                    // Contrasena inicial = cedula (politica institucional).
                    'password_hash' => Security::hashPassword($cedula),
                    'role_id'       => 3,
                    'first_name'    => $request->input('first_name'),
                    'last_name'     => $request->input('last_name'),
                    'status'        => 'activo',
                    'must_change_password' => 0,
                ));
                Database::execute('INSERT INTO students (user_id) VALUES (?)', array($userId));
                $studentId = Database::lastInsertId();

                $students = new StudentRepository();
                $students->createBalanceRow($studentId);
                $students->enroll($studentId, $request->int('course_id'), (int) $year['id']);
                return $studentId;
            });
        } catch (\Exception $e) {
            $this->error('No fue posible crear el estudiante.', '/admin/estudiantes');
            return;
        }

        AuditService::log('crear', 'estudiantes', 'Estudiante ' . $cedula, 'student', $studentId);
        $this->success('Estudiante creado. Su contrasena inicial es su numero de cedula.', '/admin/estudiantes');
    }

    public function show(Request $request)
    {
        $studentId = $request->paramInt('id');
        $students = new StudentRepository();
        $student = $students->findDetailed($studentId);
        $this->authorize($student !== null, 'El estudiante no existe.');

        $points = new PointsService();

        $this->view('admin/student-detail', array(
            'title'    => $student['first_name'] . ' ' . $student['last_name'],
            'student'  => $student,
            'courses'  => (new AcademicRepository())->courses(),
            'history'  => $points->history($studentId, 50),
            'balance'  => $points->verifyBalance($studentId),
            'attempts' => Database::select(
                'SELECT sa.id, sa.score, sa.max_score, sa.points_earned, sa.status, sa.finished_at,
                        l.name AS level_name, s.name AS subject_name
                 FROM student_attempts sa
                 INNER JOIN levels l ON l.id = sa.level_id
                 LEFT JOIN subjects s ON s.id = sa.subject_id
                 WHERE sa.student_id = ? ORDER BY sa.id DESC LIMIT 30',
                array($studentId)
            ),
        ));
    }

    public function update(Request $request)
    {
        $studentId = $request->paramInt('id');
        $students = new StudentRepository();
        $student = $students->findDetailed($studentId);
        $this->authorize($student !== null, 'El estudiante no existe.');

        $users = new UserRepository();
        $cedula = $request->input('cedula', $student['cedula']);

        if ($cedula !== $student['cedula'] && $users->cedulaExists($cedula, $student['user_id'])) {
            $this->error('Ya existe otro usuario con esa cedula.', '/admin/estudiante/' . $studentId);
            return;
        }

        $users->update($student['user_id'], array(
            'cedula'     => $cedula,
            'first_name' => $request->input('first_name', $student['first_name']),
            'last_name'  => $request->input('last_name', $student['last_name']),
            'status'     => $request->input('status', $student['status']),
        ));

        if ($request->int('course_id')) {
            $year = (new AcademicRepository())->currentYear();
            if ($year) {
                $students->enroll($studentId, $request->int('course_id'), (int) $year['id']);
            }
        }

        AuditService::log('editar', 'estudiantes', 'Estudiante #' . $studentId, 'student', $studentId);
        $this->success('Estudiante actualizado.', '/admin/estudiante/' . $studentId);
    }

    public function resetPassword(Request $request)
    {
        $studentId = $request->paramInt('id');
        $student = (new StudentRepository())->findDetailed($studentId);
        $this->authorize($student !== null, 'El estudiante no existe.');

        try {
            // Vuelve a la contrasena institucional inicial: la cedula.
            (new AuthService())->resetPassword($student['user_id'], $student['cedula'], false);
            $this->success('Contrasena restablecida al numero de cedula.', '/admin/estudiante/' . $studentId);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/estudiante/' . $studentId);
        }
    }

    public function destroy(Request $request)
    {
        $studentId = $request->paramInt('id');
        $student = (new StudentRepository())->findDetailed($studentId);
        $this->authorize($student !== null, 'El estudiante no existe.');

        // Eliminacion logica: se conserva todo el historial academico.
        (new UserRepository())->update($student['user_id'], array('status' => 'eliminado'));
        AuditService::log('eliminar', 'estudiantes', 'Estudiante #' . $studentId, 'student', $studentId);
        $this->success('Estudiante desactivado. Su historial se conserva.', '/admin/estudiantes');
    }

    // ------------------------ Importacion masiva ----------------------

    public function importForm(Request $request)
    {
        $this->view('admin/students-import', array(
            'title'   => 'Importar estudiantes',
            'preview' => Session::flash('import_preview'),
            'year'    => (new AcademicRepository())->currentYear(),
        ));
    }

    public function importTemplate(Request $request)
    {
        Response::download((new ImportService())->template(), 'plantilla-estudiantes.csv');
    }

    public function importPreview(Request $request)
    {
        $year = (new AcademicRepository())->currentYear();
        if (!$year) {
            $this->error('Debes configurar un anio lectivo vigente.', '/admin/anios');
            return;
        }

        try {
            $path = Uploader::csv($request->file('archivo'));
            $preview = (new ImportService())->preview($path, (int) $year['id']);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/estudiantes/importar');
            return;
        }

        // Los validos quedan en sesion para confirmarse en el segundo paso.
        Session::set('_import_valid', $preview['valid']);
        Session::set('_import_report', $preview);
        Session::flash('import_preview', $preview);
        $this->redirect('/admin/estudiantes/importar');
    }

    public function importConfirm(Request $request)
    {
        $valid = Session::get('_import_valid');
        $year = (new AcademicRepository())->currentYear();

        if (!$valid || !$year) {
            $this->error('No hay una previsualizacion vigente. Sube el archivo nuevamente.', '/admin/estudiantes/importar');
            return;
        }

        try {
            $result = (new ImportService())->commit($valid, (int) $year['id']);
            Session::forget('_import_valid');
            $this->success('Importacion completada: ' . $result['imported'] . ' estudiante(s) creados, '
                . $result['skipped'] . ' omitidos.', '/admin/estudiantes');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/estudiantes/importar');
        }
    }

    public function importErrors(Request $request)
    {
        $report = Session::get('_import_report');
        if (!$report) {
            $this->error('No hay un reporte disponible.', '/admin/estudiantes/importar');
            return;
        }
        Response::download((new ImportService())->errorReport($report), 'errores-importacion.csv');
    }
}
