<?php
/**
 * Acceso de solo lectura a la configuracion cargada desde /config.
 */
namespace App\Core;

class Config
{
    private static $items = array();

    public static function load(array $items)
    {
        self::$items = $items;
    }

    /** Soporta notacion de punto: Config::get('db.host') */
    public static function get($key, $default = null)
    {
        $segments = explode('.', $key);
        $value = self::$items;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function all()
    {
        return self::$items;
    }

    /**
     * Prefijo de URL bajo el que se publica la aplicacion.
     *
     * Si app.base_path esta vacio se deduce del propio index.php, de modo
     * que la aplicacion funciona igual publicada en la raiz del sitio, como
     * aplicacion de IIS (/edujuego) o como subcarpeta (/edujuego/public)
     * sin tener que tocar la configuracion.
     *
     * Devuelve '' o un prefijo sin barra final: '/edujuego'.
     */
    public static function basePath()
    {
        static $resolved = null;
        if ($resolved !== null) {
            return $resolved;
        }

        $configured = trim((string) self::get('app.base_path', ''));
        if ($configured !== '' && $configured !== '/') {
            $resolved = '/' . trim(str_replace('\\', '/', $configured), '/');
            return $resolved;
        }

        $script = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
        $directory = rtrim(str_replace('\\', '/', dirname($script)), '/');
        $resolved = ($directory === '' || $directory === '.' || $directory === '/') ? '' : $directory;
        return $resolved;
    }
}
