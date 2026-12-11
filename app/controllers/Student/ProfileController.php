<?php
namespace App\Controllers\Student;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Repositories\StudentRepository;
use App\Services\AuthService;
use App\Services\SettingsService;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $studentId = Auth::studentId();
        $this->view('student/profile', array(
            'title'   => 'Mi perfil',
            'student' => (new StudentRepository())->findDetailed($studentId),
            'canChangePassword' => SettingsService::bool('student_can_change_password', true),
        ));
    }

    public function updateAlias(Request $request)
    {
        $studentId = Auth::studentId();
        $alias = trim((string) $request->input('alias'));

        if ($alias !== '' && !preg_match('/^[A-Za-z0-9 _.-]{3,40}$/u', $alias)) {
            $this->error('El alias solo admite letras, numeros y espacios (3 a 40 caracteres).', '/estudiante/perfil');
            return;
        }

        Database::execute('UPDATE students SET alias = ? WHERE id = ?', array($alias !== '' ? $alias : null, $studentId));
        $this->success('Tu alias se actualizo.', '/estudiante/perfil');
    }

    public function changePassword(Request $request)
    {
        if (!SettingsService::bool('student_can_change_password', true)) {
            $this->abort(403, 'El cambio de contrasena esta deshabilitado.');
        }
        try {
            (new AuthService())->changePassword(
                Auth::id(),
                $request->input('current_password'),
                $request->input('new_password'),
                $request->input('confirm_password'),
                true
            );
            $this->success('Contrasena actualizada.', '/estudiante/perfil');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/estudiante/perfil');
        }
    }
}
