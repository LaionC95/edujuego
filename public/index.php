<?php
/**
 * EduJuego - Punto de entrada unico (front controller).
 * Todas las peticiones pasan por aqui gracias a la regla de URL Rewrite.
 */

define('PUBLIC_PATH',  __DIR__);
define('ROOT_PATH',    dirname(__DIR__));
define('APP_PATH',     ROOT_PATH . '/app');
define('CONFIG_PATH',  ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');

if (!is_file(CONFIG_PATH . '/config.php')) {
    http_response_code(500);
    echo 'Falta el archivo config/config.php. Copia config/config.example.php y configuralo.';
    exit;
}

require APP_PATH . '/core/Autoloader.php';
App\Core\Autoloader::register();
require APP_PATH . '/helpers/functions.php';

$app = new App\Core\App();
$app->run();
