<?php
/**
 * Configuracion del sistema con cache en memoria por peticion.
 */
namespace App\Services;

use App\Repositories\SettingRepository;

class SettingsService
{
    private static $cache = null;

    public static function get($key, $default = null)
    {
        if (self::$cache === null) {
            try {
                $repo = new SettingRepository();
                self::$cache = $repo->asMap();
            } catch (\Exception $e) {
                self::$cache = array();
            }
        }
        return array_key_exists($key, self::$cache) && self::$cache[$key] !== null
            ? self::$cache[$key]
            : $default;
    }

    public static function bool($key, $default = false)
    {
        $value = self::get($key, $default ? '1' : '0');
        return in_array((string) $value, array('1', 'true', 'on'), true);
    }

    public static function int($key, $default = 0)
    {
        return (int) self::get($key, $default);
    }

    public static function set($key, $value, $userId = null)
    {
        $repo = new SettingRepository();
        $repo->set($key, $value, $userId);
        if (is_array(self::$cache)) {
            self::$cache[$key] = $value;
        }
    }

    public static function flush()
    {
        self::$cache = null;
    }
}
