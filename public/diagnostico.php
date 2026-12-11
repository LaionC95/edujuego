<?php
/**
 * EduJuego - Diagnostico temporal.
 *
 * Colocar en la carpeta public/ y abrir en el navegador:
 *   https://app.ejemplo.edu.ec/edujuego/public/diagnostico.php
 *
 * BORRAR ESTE ARCHIVO EN CUANTO TERMINES. No expone contrasenas, pero
 * si revela rutas del servidor y version de PHP.
 */

// Este archivo SI muestra los errores: es justamente su proposito.
ini_set('display_errors', '1');
error_reporting(E_ALL);

header('Content-Type: text/html; charset=utf-8');

$ok = array();
$fail = array();
$info = array();

function check(&$ok, &$fail, $label, $condition, $detail = '')
{
    if ($condition) {
        $ok[] = $label . ($detail ? ' — ' . $detail : '');
    } else {
        $fail[] = $label . ($detail ? ' — ' . $detail : '');
    }
}

// ---------------------------------------------------------------- PHP
$info['Version de PHP'] = PHP_VERSION;
$info['SAPI'] = PHP_SAPI;
$info['SCRIPT_NAME'] = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '(vacio)';
$info['REQUEST_URI'] = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '(vacio)';
$info['Prefijo deducido de SCRIPT_NAME'] = rtrim(str_replace('\\', '/', dirname($info['SCRIPT_NAME'])), '/');

check($ok, $fail, 'PHP 7.4 o superior', version_compare(PHP_VERSION, '7.4.0', '>='), PHP_VERSION);

foreach (array('pdo_mysql', 'mbstring', 'fileinfo', 'gd', 'openssl', 'json') as $extension) {
    check($ok, $fail, 'Extension ' . $extension, extension_loaded($extension));
}

// ------------------------------------------------------------- Rutas
$publicPath  = __DIR__;
$rootPath    = dirname($publicPath);
$appPath     = $rootPath . '/app';
$configPath  = $rootPath . '/config';
$storagePath = $rootPath . '/storage';

$info['Carpeta public'] = $publicPath;
$info['Raiz del proyecto'] = $rootPath;

check($ok, $fail, 'Existe app/core/Autoloader.php', is_file($appPath . '/core/Autoloader.php'));
check($ok, $fail, 'Existe config/config.php', is_file($configPath . '/config.php'));
check($ok, $fail, 'Existe routes/web.php', is_file($rootPath . '/routes/web.php'));
check($ok, $fail, 'storage/logs escribible', is_dir($storagePath . '/logs') && is_writable($storagePath . '/logs'));
check($ok, $fail, 'public/uploads escribible', is_dir($publicPath . '/uploads') && is_writable($publicPath . '/uploads'));
check($ok, $fail, 'CSS presente', is_file($publicPath . '/assets/css/edujuego.css'));

// Sintaxis de los archivos que toco el parche
foreach (array('app/core/Config.php', 'app/core/Request.php', 'app/helpers/functions.php') as $relative) {
    $file = $rootPath . '/' . $relative;
    if (!is_file($file)) {
        $fail[] = 'Falta ' . $relative;
        continue;
    }
    $contents = file_get_contents($file);
    check($ok, $fail, $relative . ' sin BOM al inicio', substr($contents, 0, 3) !== "\xEF\xBB\xBF",
        'un BOM antes de <?php rompe las cabeceras');
    check($ok, $fail, $relative . ' empieza con <?php', strpos(ltrim($contents), '<?php') === 0);
}

// ------------------------------------------------------ Configuracion
$config = null;
if (is_file($configPath . '/config.php')) {
    try {
        $config = require $configPath . '/config.php';
        check($ok, $fail, 'config.php devuelve un arreglo', is_array($config));
        if (is_array($config)) {
            $info['app.base_path configurado'] = isset($config['app']['base_path'])
                ? "'" . $config['app']['base_path'] . "'" : '(no definido)';
            $info['Base de datos'] = isset($config['db']['database']) ? $config['db']['database'] : '(no definido)';
            $info['Zona horaria'] = isset($config['app']['timezone']) ? $config['app']['timezone'] : '(no definido)';
        }
    } catch (Exception $e) {
        $fail[] = 'config.php lanzo una excepcion: ' . $e->getMessage();
    }
}

// -------------------------------------------------------------- Sesion
$savePath = ini_get('session.save_path');
$info['session.save_path'] = $savePath !== '' ? $savePath : '(vacio: usa el temporal del sistema)';
if ($savePath !== '' && strpos($savePath, ';') === false) {
    check($ok, $fail, 'Carpeta de sesiones escribible', is_dir($savePath) && is_writable($savePath), $savePath);
}
$started = @session_start();
check($ok, $fail, 'La sesion inicia correctamente', $started !== false);
if ($started) {
    session_write_close();
}

// ---------------------------------------------------------- Autoloader
if (is_file($appPath . '/core/Autoloader.php')) {
    define('ROOT_PATH', $rootPath);
    define('APP_PATH', $appPath);
    define('CONFIG_PATH', $configPath);
    define('PUBLIC_PATH', $publicPath);
    define('STORAGE_PATH', $storagePath);

    require $appPath . '/core/Autoloader.php';
    App\Core\Autoloader::register();

    check($ok, $fail, 'Se carga la clase Config', class_exists('App\Core\Config'));
    check($ok, $fail, 'Se carga la clase Request', class_exists('App\Core\Request'));
    check($ok, $fail, 'Se carga la clase Router', class_exists('App\Core\Router'));

    if (class_exists('App\Core\Config') && is_array($config)) {
        App\Core\Config::load($config);
        if (method_exists('App\Core\Config', 'basePath')) {
            $info['Prefijo que usara la aplicacion'] = "'" . App\Core\Config::basePath() . "'";
            $ok[] = 'El parche del prefijo esta aplicado (Config::basePath existe)';
        } else {
            $fail[] = 'Config::basePath() NO existe: el parche no quedo aplicado en app/core/Config.php';
        }
    }

    // ------------------------------------------------------ Base de datos
    if (is_array($config) && isset($config['db'])) {
        $db = $config['db'];
        $dsn = 'mysql:host=' . $db['host'] . ';port=' . (isset($db['port']) ? $db['port'] : '3306')
             . ';dbname=' . $db['database'] . ';charset=' . (isset($db['charset']) ? $db['charset'] : 'utf8mb4');
        try {
            $pdo = new PDO($dsn, $db['username'], $db['password'], array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ));
            $ok[] = 'Conexion a la base de datos correcta';

            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            check($ok, $fail, 'El esquema esta cargado', count($tables) > 10,
                count($tables) . ' tabla(s) encontradas');

            foreach (array('users', 'system_settings', 'levels', 'student_attempts') as $table) {
                check($ok, $fail, 'Tabla ' . $table, in_array($table, $tables, true));
            }

            if (in_array('users', $tables, true)) {
                $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                check($ok, $fail, 'Hay usuarios registrados', $count > 0, $count . ' usuario(s)');
            }
        } catch (PDOException $e) {
            // Mensaje del motor sin exponer la contrasena.
            $fail[] = 'Conexion a la base de datos FALLIDA: ' . $e->getMessage();
        }
    }
}

// ------------------------------------------------------------- Salida
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Diagnostico EduJuego</title>
<style>
  body { font-family: Segoe UI, system-ui, sans-serif; margin: 0; background: #f2f7fe; color: #12263f; }
  .wrap { max-width: 860px; margin: 0 auto; padding: 28px 20px 60px; }
  h1 { font-size: 22px; margin: 0 0 4px; }
  .sub { color: #64748b; font-size: 14px; margin-bottom: 22px; }
  .box { background: #fff; border: 1px solid #e3ecf7; border-radius: 14px; padding: 18px 20px; margin-bottom: 16px; }
  h2 { font-size: 15px; margin: 0 0 12px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; }
  li { margin-bottom: 6px; line-height: 1.45; }
  .fail li { color: #b02a37; }
  .ok li { color: #1d6f42; }
  table { width: 100%; border-collapse: collapse; font-size: 14px; }
  td { padding: 6px 8px; border-bottom: 1px solid #eef4fb; vertical-align: top; }
  td:first-child { color: #64748b; width: 42%; }
  code { background: #f2f7fe; padding: 2px 6px; border-radius: 5px; }
  .warn { background: #fff6e5; border-color: #ffd591; }
</style>
</head>
<body>
<div class="wrap">
  <h1>Diagnostico de EduJuego</h1>
  <p class="sub">Revisa primero los problemas. Borra este archivo cuando termines.</p>

  <?php if ($fail): ?>
    <div class="box fail" style="border-color:#f1aeb5">
      <h2>Problemas encontrados (<?= count($fail) ?>)</h2>
      <ul><?php foreach ($fail as $item): ?><li><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
    </div>
  <?php else: ?>
    <div class="box" style="border-color:#a3d9b1">
      <h2>Sin problemas detectados</h2>
      <p style="margin:0">Todas las comprobaciones pasaron. Si el error 500 persiste,
         revisa <code>storage\logs</code> y el <code>error_log</code> de PHP.</p>
    </div>
  <?php endif; ?>

  <div class="box">
    <h2>Entorno</h2>
    <table>
      <?php foreach ($info as $label => $value): ?>
        <tr><td><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></td>
            <td><code><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></code></td></tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="box ok">
    <h2>Comprobaciones correctas (<?= count($ok) ?>)</h2>
    <ul><?php foreach ($ok as $item): ?><li><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
  </div>

  <div class="box warn">
    <h2>Antes de cerrar</h2>
    <p style="margin:0">Elimina <code>public/diagnostico.php</code> del servidor.</p>
  </div>
</div>
</body>
</html>
