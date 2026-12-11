<?php
namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Security;
use App\Core\Validator;
use App\Repositories\AssignmentRepository;
use App\Repositories\TeacherRepository;
use App\Repositories\UserRepository;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\SettingsService;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $filters = array('search' => $request->query('q'));
        $page = Paginator::resolve($request);
        $perPage = 25;
        $result = (new TeacherRepository())->paginate($filters, $perPage, ($page - 1) * $perPage);

        $this->view('admin/teachers', array(
            'title'     => 'Docentes',
            'paginator' => new Paginator($result['rows'], $result['total'], $page, $perPage, $_GET),
            'filters'   => $filters,
            'defaultPassword' => SettingsService::get('teacher_default_password', 'Docente2026*'),
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('cedula', 'La cedula')
            ->cedula('cedula', 'La cedula')
            ->required('first_name', 'Los nombres')
            ->required('last_name', 'Los apellidos')
            ->email('email', 'El correo');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/docentes');
            return;
        }

        $users = new UserRepository();
        $cedula = $request->input('cedula');
        if ($users->cedulaExists($cedula)) {
            $this->error('Ya existe un usuario con esa cedula.', '/admin/docentes');
            return;
        }

        $initialPassword = SettingsService::get('teacher_default_password', 'Docente2026*');

        $teacherId = Database::transaction(function () use ($request, $users, $cedula, $initialPassword) {
            $userId = $users->insert(array(
                'cedula'        => $cedula,
                'password_hash' => Security::hashPassword($initialPassword),
                'role_id'       => 2,
                'first_name'    => $request->input('first_name'),
                'last_name'     => $request->input('last_name'),
                'email'         => $request->input('email') ?: null,
                'status'        => 'activo',
                // Cambio obligatorio en el primer ingreso.
                'must_change_password' => 1,
            ));
            Database::execute('INSERT INTO teachers (user_id, title) VALUES (?,?)',
                array($userId, $request->input('title')));
            return Database::lastInsertId();
        });

        AuditService::log('crear', 'docentes', 'Docente ' . $cedula, 'teacher', $teacherId);
        $this->success('Docente creado. Contrasena inicial: ' . $initialPassword
            . ' (debera cambiarla al ingresar).', '/admin/docentes');
    }

    public function show(Request $request)
    {
        $teacherId = $request->paramInt('id');
        $teacher = (new TeacherRepository())->findDetailed($teacherId);
        $this->authorize($teacher !== null, 'El docente no existe.');

        $this->view('admin/teacher-detail', array(
            'title'       => $teacher['first_name'] . ' ' . $teacher['last_name'],
            'teacher'     => $teacher,
            'assignments' => (new AssignmentRepository())->forTeacher($teacherId),
        ));
    }

    public function update(Request $request)
    {
        $teacherId = $request->paramInt('id');
        $teacher = (new TeacherRepository())->findDetailed($teacherId);
        $this->authorize($teacher !== null, 'El docente no existe.');

        $users = new UserRepository();
        $cedula = $request->input('cedula', $teacher['cedula']);
        if ($cedula !== $teacher['cedula'] && $users->cedulaExists($cedula, $teacher['user_id'])) {
            $this->error('Ya existe otro usuario con esa cedula.', '/admin/docente/' . $teacherId);
            return;
        }

        $users->update($teacher['user_id'], array(
            'cedula'     => $cedula,
            'first_name' => $request->input('first_name', $teacher['first_name']),
            'last_name'  => $request->input('last_name', $teacher['last_name']),
            'email'      => $request->input('email') ?: null,
            'status'     => $request->input('status', $teacher['status']),
        ));
        Database::execute('UPDATE teachers SET title = ? WHERE id = ?',
            array($request->input('title'), $teacherId));

        AuditService::log('editar', 'docentes', 'Docente #' . $teacherId, 'teacher', $teacherId);
        $this->success('Docente actualizado.', '/admin/docente/' . $teacherId);
    }

    public function resetPassword(Request $request)
    {
        $teacherId = $request->paramInt('id');
        $teacher = (new TeacherRepository())->findDetailed($teacherId);
        $this->authorize($teacher !== null, 'El docente no existe.');

        $password = SettingsService::get('teacher_default_password', 'Docente2026*');
        try {
            (new AuthService())->resetPassword($teacher['user_id'], $password, true);
            $this->success('Contrasena restablecida a la clave inicial configurada.', '/admin/docente/' . $teacherId);
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/docente/' . $teacherId);
        }
    }

    public function destroy(Request $request)
    {
        $teacherId = $request->paramInt('id');
        $teacher = (new TeacherRepository())->findDetailed($teacherId);
        $this->authorize($teacher !== null, 'El docente no existe.');

        (new UserRepository())->update($teacher['user_id'], array('status' => 'eliminado'));
        AuditService::log('eliminar', 'docentes', 'Docente #' . $teacherId, 'teacher', $teacherId);
        $this->success('Docente desactivado.', '/admin/docentes');
    }
}
