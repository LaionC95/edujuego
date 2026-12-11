<?php
/**
 * EduJuego - Autoloader PSR-4 simplificado (sin Composer).
 * Mapea el namespace App\ a la carpeta /app.
 */
namespace App\Core;

class Autoloader
{
    /** @var array Mapa de segmento de namespace => carpeta real */
    private static $folders = array(
        'Core'         => 'core',
        'Controllers'  => 'controllers',
        'Repositories' => 'repositories',
        'Services'     => 'services',
        'Middlewares'  => 'middlewares',
        'Helpers'      => 'helpers',
    );

    public static function register()
    {
        spl_autoload_register(array(__CLASS__, 'load'));
    }

    public static function load($class)
    {
        if (strpos($class, 'App\\') !== 0) {
            return;
        }
        $parts = explode('\\', substr($class, 4));
        if (isset(self::$folders[$parts[0]])) {
            $parts[0] = self::$folders[$parts[0]];
        }
        $path = APP_PATH . '/' . implode('/', $parts) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    }
}
