<?php
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\AppException;
use App\Core\Request;

class AdminMiddleware
{
    public function handle(Request $request)
    {
        if (!Auth::isAdmin()) {
            throw new AppException('Esta seccion es exclusiva del administrador.', 403);
        }
        return true;
    }
}
