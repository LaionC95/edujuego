<?php
/**
 * Exige sesion activa. Sin sesion no se llega a ningun controlador.
 */
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware
{
    public function handle(Request $request)
    {
        if (Auth::check()) {
            return true;
        }
        if ($request->wantsJson()) {
            Response::json(array('ok' => false, 'error' => 'Sesion expirada.', 'redirect' => '/login'), 401);
            return false;
        }
        if (Session::has('_expired')) {
            Session::forget('_expired');
            Session::flash('error', 'Tu sesion expiro por inactividad. Vuelve a iniciar sesion.');
        }
        Response::redirect('/login');
        return false;
    }
}
