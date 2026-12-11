<?php
/**
 * Utilidades transversales de seguridad: CSRF, escape de salida,
 * generacion de tokens y nombres de archivo seguros.
 */
namespace App\Core;

class Security
{
    /** Devuelve (y crea si hace falta) el token CSRF de la sesion. */
    public static function csrfToken()
    {
        if (!Session::has('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('_csrf_token');
    }

    public static function csrfField()
    {
        return '<input type="hidden" name="_token" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf($token)
    {
        $stored = Session::get('_csrf_token');
        return is_string($token) && is_string($stored) && $stored !== '' && hash_equals($stored, $token);
    }

    /** Escape de salida HTML. Usar SIEMPRE al imprimir datos. */
    public static function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function randomToken($bytes = 32)
    {
        return bin2hex(random_bytes($bytes));
    }

    /** Nombre de archivo aleatorio: nunca se usa el nombre del usuario. */
    public static function safeFileName($extension)
    {
        return date('Ymd') . '_' . bin2hex(random_bytes(12)) . '.' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));
    }

    public static function hashPassword($plain)
    {
        return password_hash($plain, PASSWORD_BCRYPT, array('cost' => 10));
    }

    public static function verifyPassword($plain, $hash)
    {
        return password_verify($plain, $hash);
    }

    public static function needsRehash($hash)
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, array('cost' => 10));
    }

    /** Politica minima de contrasena. Devuelve array de errores. */
    public static function passwordProblems($password)
    {
        $errors = array();
        if (strlen($password) < 8) {
            $errors[] = 'Debe tener al menos 8 caracteres.';
        }
        if (!preg_match('/[A-Za-z]/', $password)) {
            $errors[] = 'Debe incluir al menos una letra.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Debe incluir al menos un numero.';
        }
        return $errors;
    }

    public static function clientIp()
    {
        $candidates = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        foreach ($candidates as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }

    public static function userAgent()
    {
        return isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 250) : null;
    }

    /** Cabeceras de seguridad basicas para todas las respuestas HTML. */
    public static function sendSecurityHeaders()
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 0');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }
}
