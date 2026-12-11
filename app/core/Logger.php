<?php
/**
 * Log a archivo diario en /storage/logs. Nunca se muestra al usuario.
 */
namespace App\Core;

class Logger
{
    public static function error($message, array $context = array())
    {
        self::write('ERROR', $message, $context);
    }

    public static function warning($message, array $context = array())
    {
        self::write('WARNING', $message, $context);
    }

    public static function info($message, array $context = array())
    {
        self::write('INFO', $message, $context);
    }

    private static function write($level, $message, array $context)
    {
        $dir = defined('STORAGE_PATH') ? STORAGE_PATH . '/logs' : sys_get_temp_dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        $line = sprintf(
            "[%s] %s: %s %s%s",
            date('Y-m-d H:i:s'),
            $level,
            $message,
            $context ? json_encode($context, JSON_UNESCAPED_UNICODE) : '',
            PHP_EOL
        );
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
