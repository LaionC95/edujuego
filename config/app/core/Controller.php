<?php
/**
 * Controlador base. Contiene solo utilidades de entrada/salida:
 * la logica de negocio vive en /services.
 */
namespace App\Core;

abstract class Controller
{
    protected function view($view, array $data = array(), $layout = 'layouts/app')
    {
        Security::sendSecurityHeaders();
        View::render($view, $data, $layout);
    }

    protected function json($data, $status = 200)
    {
        Response::json($data, $status);
    }

    protected function redirect($path)
    {
        Response::redirect($path);
    }

    protected function back(Request $request, $fallback = '/')
    {
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : null;
        if ($referer && strpos($referer, '://') !== false) {
            $host = parse_url($referer, PHP_URL_HOST);
            if ($host === (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '')) {
                Response::redirect($referer);
            }
        }
        Response::redirect($fallback);
    }

    protected function success($message, $redirectTo = null)
    {
        Session::flash('success', $message);
        if ($redirectTo !== null) {
            $this->redirect($redirectTo);
        }
    }

    protected function error($message, $redirectTo = null)
    {
        Session::flash('error', $message);
        if ($redirectTo !== null) {
            $this->redirect($redirectTo);
        }
    }

    /** Mantiene los datos del formulario tras un error de validacion. */
    protected function withInput(array $input, array $errors = array())
    {
        unset($input['_token'], $input['password'], $input['password_confirmation']);
        Session::flash('old', $input);
        Session::flash('errors', $errors);
    }

    protected function old($key, $default = '')
    {
        $old = Session::get('_flash_old');
        return isset($old[$key]) ? $old[$key] : $default;
    }

    protected function abort($code, $message = null)
    {
        throw new AppException($message ?: 'Acceso no permitido.', $code);
    }

    /** Aborta si la condicion de permiso no se cumple. */
    protected function authorize($condition, $message = 'No tienes permiso para acceder a este recurso.')
    {
        if (!$condition) {
            Logger::warning('Intento de acceso no autorizado', array(
                'user' => Auth::id(),
                'path' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '',
            ));
            throw new AppException($message, 403);
        }
    }
}
