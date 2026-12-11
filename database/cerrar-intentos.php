<?php
/**
 * Cierra los intentos cuyo tiempo expiro y quedaron abiertos.
 * Pensado para el Programador de tareas de Windows (cada 10 minutos):
 *   C:\PHP74\php.exe C:\inetpub\wwwroot\edujuego\database\cerrar-intentos.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo se ejecuta desde consola.');
}

define('ROOT_PATH',    dirname(__DIR__));
define('PUBLIC_PATH',  ROOT_PATH . '/public');
define('APP_PATH',     ROOT_PATH . '/app');
define('CONFIG_PATH',  ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');

require APP_PATH . '/core/Autoloader.php';
App\Core\Autoloader::register();
require APP_PATH . '/helpers/functions.php';

App\Core\Config::load(require CONFIG_PATH . '/config.php');
date_default_timezone_set(App\Core\Config::get('app.timezone', 'America/Guayaquil'));

$closed = (new App\Services\QuizService())->closeExpiredAttempts(200);
echo date('Y-m-d H:i:s') . ' - intentos cerrados: ' . (int) $closed . PHP_EOL;
