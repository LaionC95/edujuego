<?php
/**
 * Fuerza el cambio de contrasena inicial antes de usar el sistema.
 */
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

class PasswordChangeMiddleware
{
    public function handle(Request $request)
    {
        if (!Auth::check() || !Auth::mustChangePassword()) {
            return true;
        }
        if (strpos($request->path(), '/cambiar-clave') === 0 || $request->path() === '/logout') {
            return true;
        }
        if ($request->wantsJson()) {
            Response::json(array('ok' => false, 'error' => 'Debes cambiar tu contrasena.', 'redirect' => '/cambiar-clave'), 403);
            return false;
        }
        Response::redirect('/cambiar-clave');
        return false;
    }
}
