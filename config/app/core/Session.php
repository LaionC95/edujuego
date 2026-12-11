<?php
/**
 * Manejo de sesion seguro: cookie httpOnly, regeneracion de ID,
 * proteccion de session fixation y expiracion por inactividad.
 */
namespace App\Core;

class Session
{
    private static $started = false;

    public static function start()
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        session_name(Config::get('session.name', 'EDUJUEGOSESSID'));
        session_set_cookie_params(array(
            'lifetime' => 0,
            'path'     => Config::get('app.base_path', '/') ?: '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ));

        $savePath = Config::get('session.save_path');
        if ($savePath && is_dir($savePath)) {
            session_save_path($savePath);
        }

        session_start();
        self::$started = true;

        // Vincula la sesion al agente para dificultar el secuestro.
        $fingerprint = hash('sha256', (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '') . Config::get('app.key', ''));
        if (!isset($_SESSION['_fingerprint'])) {
            $_SESSION['_fingerprint'] = $fingerprint;
        } elseif (!hash_equals($_SESSION['_fingerprint'], $fingerprint)) {
            self::destroy();
            session_start();
            $_SESSION['_fingerprint'] = $fingerprint;
        }

        self::enforceIdleTimeout();
    }

    private static function enforceIdleTimeout()
    {
        $lifetime = (int) Config::get('session.lifetime_minutes', 45) * 60;
        if (isset($_SESSION['_last_activity']) && (time() - $_SESSION['_last_activity']) > $lifetime) {
            self::destroy();
            session_start();
            $_SESSION['_expired'] = true;
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function get($key, $default = null)
    {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }

    public static function set($key, $value)
    {
        $_SESSION[$key] = $value;
    }

    public static function has($key)
    {
        return isset($_SESSION[$key]);
    }

    public static function forget($key)
    {
        unset($_SESSION[$key]);
    }

    /** Mensaje de un solo uso. */
    public static function flash($key, $value = null)
    {
        if ($value === null) {
            $value = self::get('_flash_' . $key);
            self::forget('_flash_' . $key);
            return $value;
        }
        self::set('_flash_' . $key, $value);
        return null;
    }

    /** Regenera el ID de sesion (obligatorio tras autenticarse). */
    /**
     * Persiste la sesion y LIBERA EL BLOQUEO del archivo.
     *
     * Por que hace falta:
     * PHP bloquea el archivo de sesion desde session_start() hasta que
     * el script termina. Dos peticiones del MISMO usuario se serializan:
     * la segunda espera a que la primera suelte el archivo. Con el mundo
     * 3D sondeando varias veces por segundo, cualquier otra pestana de
     * EduJuego de ese estudiante quedaria esperando su turno.
     *
     * Cuando usarlo: en peticiones que ya LEYERON lo que necesitaban de
     * la sesion y no van a escribir nada mas en ella. Tras llamarlo,
     * $_SESSION sigue legible pero los cambios NO se guardan.
     *
     * Lo escrito antes de la llamada (incluido _last_activity, que
     * mantiene viva la sesion) si se persiste.
     */
    public static function releaseLock()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    /** ¿Sigue abierta la sesion para escritura? */
    public static function isWritable()
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public static function regenerate()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
