<?php
namespace App\Controllers;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Services\AuthService;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $this->view('auth/login', array(), 'layouts/blank');
    }

    public function login(Request $request)
    {
        try {
            $this->throttleForm();
            $user = (new AuthService())->attempt($request->input('cedula'), $request->input('password'));

            if ((int) $user['must_change_password'] === 1) {
                $this->redirect('/cambiar-clave');
            }
            $this->redirect(Auth::homePath());
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('old', array('cedula' => $request->input('cedula')));
            $this->redirect('/login');
        }
    }

    public function logout(Request $request)
    {
        (new AuthService())->logout();
        Session::start();
        Session::flash('success', 'Cerraste sesion correctamente.');
        $this->redirect('/login');
    }

    public function showChangePassword(Request $request)
    {
        $this->view('auth/change-password', array(
            'forced' => Auth::mustChangePassword(),
        ), 'layouts/blank');
    }

    public function changePassword(Request $request)
    {
        try {
            (new AuthService())->changePassword(
                Auth::id(),
                $request->input('current_password'),
                $request->input('new_password'),
                $request->input('confirm_password'),
                !Auth::mustChangePassword() || $request->input('current_password') !== ''
            );
            $this->success('Tu contrasena se actualizo correctamente.');
            $this->redirect(Auth::homePath());
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/cambiar-clave');
        }
    }

    /** Pequena defensa contra envios automatizados del formulario. */
    private function throttleForm()
    {
        $last = Session::get('_last_login_post', 0);
        if ((time() - $last) < 1) {
            throw new AppException('Espera un momento antes de volver a intentar.', 429);
        }
        Session::set('_last_login_post', time());
    }
}
