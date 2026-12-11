<?php
/** Impide que un usuario autenticado vuelva al login. */
namespace App\Middlewares;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

class GuestMiddleware
{
    public function handle(Request $request)
    {
        if (Auth::check()) {
            Response::redirect(Auth::homePath());
            return false;
        }
        return true;
    }
}
