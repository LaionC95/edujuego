<?php
/** Anios lectivos, periodos academicos y cursos. */
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Repositories\AcademicRepository;
use App\Services\AuditService;

class AcademicController extends Controller
{
    public function years(Request $request)
    {
        $repo = new AcademicRepository();
        $this->view('admin/years', array(
            'title'   => 'Anios lectivos',
            'years'   => $repo->years(),
            'periods' => $repo->periods(),
        ));
    }

    public function storeYear(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('name', 'El nombre')
            ->required('start_date', 'La fecha de inicio')
            ->date('start_date', 'La fecha de inicio')
            ->required('end_date', 'La fecha de fin')
            ->date('end_date', 'La fecha de fin');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/anios');
            return;
        }
        if (strtotime($request->input('end_date')) <= strtotime($request->input('start_date'))) {
            $this->error('La fecha de fin debe ser posterior a la de inicio.', '/admin/anios');
            return;
        }

        $id = (new AcademicRepository())->createYear(array(
            'name'       => $request->input('name'),
            'start_date' => $request->input('start_date'),
            'end_date'   => $request->input('end_date'),
            'status'     => $request->input('status', 'planificacion'),
        ));
        AuditService::log('crear', 'anios', 'Anio lectivo ' . $request->input('name'), 'academic_year', $id);
        $this->success('Anio lectivo creado.', '/admin/anios');
    }

    public function setCurrentYear(Request $request)
    {
        $id = $request->paramInt('id');
        (new AcademicRepository())->setCurrentYear($id);
        AuditService::log('configurar', 'anios', 'Anio lectivo vigente #' . $id, 'academic_year', $id);
        $this->success('Anio lectivo vigente actualizado.', '/admin/anios');
    }

    public function storePeriod(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('academic_year_id', 'El anio lectivo')
            ->required('name', 'El nombre del periodo')
            ->integer('ordinal', 'El orden', 1, 20)
            ->date('start_date', 'La fecha de inicio')
            ->date('end_date', 'La fecha de fin');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/anios');
            return;
        }

        $id = (new AcademicRepository())->createPeriod(array(
            'academic_year_id' => $request->int('academic_year_id'),
            'name'       => $request->input('name'),
            'ordinal'    => $request->int('ordinal', 1),
            'start_date' => $request->input('start_date'),
            'end_date'   => $request->input('end_date'),
            'status'     => $request->input('status', 'activo'),
        ));
        AuditService::log('crear', 'periodos', 'Periodo ' . $request->input('name'), 'academic_period', $id);
        $this->success('Periodo creado.', '/admin/anios');
    }

    public function setCurrentPeriod(Request $request)
    {
        $id = $request->paramInt('id');
        (new AcademicRepository())->setCurrentPeriod($id);
        AuditService::log('configurar', 'periodos', 'Periodo vigente #' . $id, 'academic_period', $id);
        $this->success('Periodo vigente actualizado.', '/admin/anios');
    }

    public function deletePeriod(Request $request)
    {
        $id = $request->paramInt('id');
        (new AcademicRepository())->deletePeriod($id);
        AuditService::log('eliminar', 'periodos', 'Periodo #' . $id, 'academic_period', $id);
        $this->success('Periodo eliminado.', '/admin/anios');
    }

    // ---------------------------- Cursos ------------------------------

    public function courses(Request $request)
    {
        $repo = new AcademicRepository();
        $yearId = (int) $request->query('anio', 0);
        $current = $repo->currentYear();

        $this->view('admin/courses', array(
            'title'   => 'Cursos y paralelos',
            'courses' => $repo->courses($yearId ?: ($current ? (int) $current['id'] : null)),
            'years'   => $repo->years(),
            'yearId'  => $yearId ?: ($current ? (int) $current['id'] : 0),
        ));
    }

    public function storeCourse(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('academic_year_id', 'El anio lectivo')
            ->required('grade_level', 'El nivel')
            ->required('parallel', 'El paralelo')
            ->maxLength('grade_level', 40, 'El nivel')
            ->maxLength('parallel', 10, 'El paralelo');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/cursos');
            return;
        }

        $grade = trim($request->input('grade_level'));
        $parallel = strtoupper(trim($request->input('parallel')));

        try {
            $id = (new AcademicRepository())->createCourse(array(
                'academic_year_id' => $request->int('academic_year_id'),
                'grade_level'      => $grade,
                'parallel'         => $parallel,
                'display_name'     => $grade . ' ' . $parallel,
                'sort_order'       => $request->int('sort_order'),
                'status'           => 'activo',
            ));
        } catch (\PDOException $e) {
            $this->error('Ese curso y paralelo ya existe en el anio lectivo seleccionado.', '/admin/cursos');
            return;
        }

        AuditService::log('crear', 'cursos', 'Curso ' . $grade . ' ' . $parallel, 'course', $id);
        $this->success('Curso creado.', '/admin/cursos');
    }

    public function updateCourse(Request $request)
    {
        $id = $request->paramInt('id');
        $repo = new AcademicRepository();
        $course = $repo->findCourse($id);
        $this->authorize($course !== null, 'El curso no existe.');

        $grade = trim($request->input('grade_level', $course['grade_level']));
        $parallel = strtoupper(trim($request->input('parallel', $course['parallel'])));

        $repo->updateCourse($id, array(
            'grade_level'  => $grade,
            'parallel'     => $parallel,
            'display_name' => $grade . ' ' . $parallel,
            'sort_order'   => $request->int('sort_order'),
            'status'       => $request->input('status', $course['status']),
        ));
        AuditService::log('editar', 'cursos', 'Curso #' . $id, 'course', $id);
        $this->success('Curso actualizado.', '/admin/cursos');
    }

    public function deleteCourse(Request $request)
    {
        $id = $request->paramInt('id');
        (new AcademicRepository())->deleteCourse($id);
        AuditService::log('eliminar', 'cursos', 'Curso #' . $id, 'course', $id);
        $this->success('Curso eliminado.', '/admin/cursos');
    }
}
