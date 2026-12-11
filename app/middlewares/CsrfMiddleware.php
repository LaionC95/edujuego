<?php
/**
 * Verifica el token CSRF en toda peticion que modifica estado.
 */
namespace App\Middlewares;

use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;

class CsrfMiddleware
{
    public function handle(Request $request)
    {
        if (in_array($request->method(), array('GET', 'HEAD', 'OPTIONS'), true)) {
            return true;
        }

        $token = $request->input('_token');
        if ($token === null && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        if (Security::verifyCsrf($token)) {
            return true;
        }

        Logger::warning('Token CSRF invalido', array('path' => $request->path(), 'ip' => Security::clientIp()));

        if ($request->wantsJson()) {
            Response::json(array('ok' => false, 'error' => 'Token de seguridad invalido. Recarga la pagina.'), 419);
            return false;
        }
        Session::flash('error', 'Tu sesion cambio o el formulario expiro. Intenta nuevamente.');
        Response::redirect('/login');
        return false;
    }
}
