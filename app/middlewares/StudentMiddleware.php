<?php
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\AppException;
use App\Core\Request;

class StudentMiddleware
{
    public function handle(Request $request)
    {
        if (!Auth::isStudent()) {
            throw new AppException('Esta seccion es exclusiva de estudiantes.', 403);
        }
        return true;
    }
}
