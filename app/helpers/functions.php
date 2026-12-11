<?php
/**
 * Funciones de apoyo para las vistas. Sin logica de negocio.
 */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Security;
use App\Core\Session;
use App\Services\SettingsService;

if (!function_exists('e')) {
    /** Escape HTML obligatorio al imprimir cualquier dato. */
    function e($value)
    {
        return Security::e($value);
    }
}

if (!function_exists('url')) {
    function url($path = '/')
    {
        return Config::basePath() . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset($path)
    {
        // La version sale de la FECHA DEL ARCHIVO, no de app.version.
        //
        // Con un valor fijo, al corregir una hoja de estilos la URL no
        // cambiaba y tanto el navegador como cualquier cache intermedia
        // (Cloudflare, proxy) seguian sirviendo la copia anterior: se
        // desplegaba una correccion y no se veia. Con la fecha del
        // archivo, cada cambio genera una URL distinta y la cache se
        // invalida sola.
        $relative = ltrim((string) $path, '/');
        $full = defined('PUBLIC_PATH') ? PUBLIC_PATH . '/' . $relative : null;
        $stamp = ($full && is_file($full)) ? @filemtime($full) : null;

        return url($relative) . '?v=' . ($stamp ? $stamp : Config::get('app.version', '1'));
    }
}

if (!function_exists('media_url')) {
    /**
     * URL de un archivo subido, con marca de version basada en su fecha
     * de modificacion. Sin esto, al reemplazar el logo institucional los
     * navegadores y cualquier cache intermedia (Cloudflare, proxy) siguen
     * sirviendo el anterior durante dias, porque la URL no cambia.
     */
    function media_url($path)
    {
        $path = ltrim((string) $path, '/');
        if ($path === '') {
            return '';
        }
        $full = PUBLIC_PATH . '/' . $path;
        $stamp = is_file($full) ? @filemtime($full) : null;
        return url($path) . ($stamp ? '?v=' . $stamp : '');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field()
    {
        return Security::csrfField();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        return Security::csrfToken();
    }
}

if (!function_exists('old_value')) {
    function old_value($key, $default = '')
    {
        $old = Session::get('_flash_old');
        if (is_array($old) && array_key_exists($key, $old)) {
            return $old[$key];
        }
        return $default;
    }
}

if (!function_exists('setting')) {
    function setting($key, $default = null)
    {
        return SettingsService::get($key, $default);
    }
}

if (!function_exists('active_if')) {
    function active_if($needle, $class = 'active')
    {
        $path = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
        return strpos($path, $needle) !== false ? $class : '';
    }
}

if (!function_exists('format_seconds')) {
    /** 392 => "06:32" */
    function format_seconds($seconds)
    {
        $seconds = max(0, (int) $seconds);
        return sprintf('%02d:%02d', floor($seconds / 60), $seconds % 60);
    }
}

if (!function_exists('format_date')) {
    function format_date($value, $withTime = true)
    {
        if (!$value) {
            return '-';
        }
        $ts = strtotime($value);
        return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts);
    }
}

if (!function_exists('format_points')) {
    function format_points($points)
    {
        return number_format((int) $points, 0, ',', '.');
    }
}

if (!function_exists('format_score')) {
    function format_score($score)
    {
        return number_format((float) $score, 2, '.', '');
    }
}

if (!function_exists('display_student_name')) {
    /**
     * Aplica la politica de privacidad configurada para mostrar el
     * nombre de un estudiante en rankings publicos.
     */
    function display_student_name($firstName, $lastName, $alias = null, $mode = null)
    {
        $mode = $mode ?: setting('ranking_display_mode', 'nombre_inicial');
        $firstName = trim((string) $firstName);
        $lastName  = trim((string) $lastName);
        switch ($mode) {
            case 'alias':
                return $alias ? $alias : (explode(' ', $firstName)[0] . '.');
            case 'nombre_completo':
                return trim($firstName . ' ' . $lastName);
            case 'nombre_inicial':
            default:
                $first = explode(' ', $firstName)[0];
                $initial = $lastName !== '' ? mb_substr($lastName, 0, 1) . '.' : '';
                return trim($first . ' ' . $initial);
        }
    }
}

if (!function_exists('can_role')) {
    function can_role($role)
    {
        return Auth::is($role);
    }
}

if (!function_exists('status_badge')) {
    function status_badge($status)
    {
        $map = array(
            'activo'      => 'success',
            'publicado'   => 'success',
            'completado'  => 'success',
            'aprobado'    => 'success',
            'entregado'   => 'primary',
            'inactivo'    => 'secondary',
            'borrador'    => 'warning',
            'pendiente'   => 'warning',
            'en_progreso' => 'info',
            'bloqueado'   => 'dark',
            'expirado'    => 'danger',
            'cancelado'   => 'danger',
            'eliminado'   => 'danger',
        );
        $color = isset($map[$status]) ? $map[$status] : 'secondary';
        return '<span class="badge bg-' . $color . '-soft text-' . $color . '">' . e(ucfirst(str_replace('_', ' ', $status))) . '</span>';
    }
}
