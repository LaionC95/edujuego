<?php
/**
 * Bootstrap de la aplicacion: configuracion, errores, sesion y ruteo.
 */
namespace App\Core;

class App
{
    /** @var Router */
    private $router;

    public function __construct()
    {
        $this->configureErrorHandling();

        Config::load(require CONFIG_PATH . '/config.php');
        date_default_timezone_set(Config::get('app.timezone', 'America/Guayaquil'));

        Session::start();
        Security::sendSecurityHeaders();

        $this->router = new Router();
        require ROOT_PATH . '/routes/web.php';
    }

    private function configureErrorHandling()
    {
        // En produccion jamas se muestran errores en pantalla.
        $debug = getenv('EDUJUEGO_DEBUG') === '1';
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        // Los avisos y advertencias se REGISTRAN, no tumban la pagina.
        // Un indice inexistente en una vista debe dejar rastro en el log,
        // no convertir una pantalla completa en un error 500.
        set_error_handler(function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            $fatal = array(E_USER_ERROR, E_RECOVERABLE_ERROR);
            if (in_array($severity, $fatal, true)) {
                throw new \ErrorException($message, 0, $severity, $file, $line);
            }

            Logger::warning($message, array(
                'archivo'  => $file,
                'linea'    => $line,
                'severidad' => $severity,
            ));
            return true;
        });

        set_exception_handler(array($this, 'handleException'));

        register_shutdown_function(function () {
            $error = error_get_last();
            if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
                Logger::error('Error fatal', $error);
            }
        });
    }

    public function router()
    {
        return $this->router;
    }

    public function run()
    {
        $request = new Request();
        try {
            $this->shareGlobals();
            if ($this->router->dispatch($request) === false) {
                $this->renderError(404, 'La pagina que buscas no existe.', $request);
            }
        } catch (\Exception $e) {
            $this->handleException($e, $request);
        }
    }

    /** Datos disponibles en todas las vistas. */
    private function shareGlobals()
    {
        View::share('auth', Auth::user());
        View::share('flashSuccess', Session::flash('success'));
        View::share('flashError', Session::flash('error'));
        View::share('flashErrors', Session::flash('errors'));
        View::share('oldInput', Session::flash('old'));
    }

    public function handleException($e, Request $request = null)
    {
        $request = $request ?: new Request();

        if ($e instanceof AppException) {
            $status = $e->getStatusCode();
            $message = $e->getMessage();
            if ($status >= 500) {
                Logger::error($message, array('file' => $e->getFile(), 'line' => $e->getLine()));
            }
        } else {
            $status = 500;
            $message = 'Ocurrio un error inesperado. El equipo de sistemas ha sido notificado.';
            Logger::error($e->getMessage(), array(
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'trace' => substr($e->getTraceAsString(), 0, 2000),
            ));
        }

        $this->renderError($status, $message, $request);
    }

    private function renderError($status, $message, Request $request)
    {
        // Descartar lo que quedo a medio generar. Sin esto, un fallo a
        // mitad de una vista deja salida parcial en el bufer y la pagina
        // de error termina pegada debajo de un HTML incompleto.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        Response::status($status);
        if ($request->wantsJson()) {
            Response::json(array('ok' => false, 'error' => $message), $status);
            return;
        }
        $view = in_array($status, array(403, 404, 405), true) ? 'errors/' . $status : 'errors/500';
        try {
            View::render($view, array('message' => $message, 'status' => $status), 'layouts/blank');
        } catch (\Exception $e) {
            echo '<h1>Error ' . (int) $status . '</h1><p>' . Security::e($message) . '</p>';
        }
    }
}
