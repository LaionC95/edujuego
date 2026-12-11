<?php
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\AppException;
use App\Core\Request;

class TeacherMiddleware
{
    public function handle(Request $request)
    {
        // El administrador tambien puede supervisar el area docente.
        if (!Auth::isTeacher() && !Auth::isAdmin()) {
            throw new AppException('Esta seccion es exclusiva de docentes.', 403);
        }
        return true;
    }
}
