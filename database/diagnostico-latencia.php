<?php
/**
 * EduJuego - De donde sale el segundo fijo.
 *
 * Las pruebas muestran ~1.100 ms por peticion tanto con 1 cliente como
 * con 10, y tambien contra localhost. Una latencia que NO crece con la
 * carga no es saturacion: es una espera fija. Este script mide cada
 * tramo por separado para localizarla.
 *
 * Ejecutar EN EL SERVIDOR:
 *   C:\PHP74\php.exe database\diagnostico-latencia.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo por consola.');
}

define('ROOT_PATH', dirname(__DIR__));
$configFile = ROOT_PATH . '/config/config.php';

if (!is_file($configFile)) {
    exit("No se encontro config/config.php\n");
}
$config = require $configFile;
$db = $config['db'];

function ms($start) { return (microtime(true) - $start) * 1000; }

function measure($times, callable $callback)
{
    $samples = array();
    for ($i = 0; $i < $times; $i++) {
        $start = microtime(true);
        try {
            $callback();
            $samples[] = ms($start);
        } catch (Exception $e) {
            return array('error' => $e->getMessage());
        }
    }
    sort($samples);
    return array(
        'min'   => $samples[0],
        'media' => array_sum($samples) / count($samples),
        'max'   => $samples[count($samples) - 1],
    );
}

function show($label, $result)
{
    if (isset($result['error'])) {
        printf("  %-42s ERROR: %s\n", $label, substr($result['error'], 0, 60));
        return;
    }
    printf("  %-42s %7.1f ms  (min %.1f / max %.1f)\n",
        $label, $result['media'], $result['min'], $result['max']);
}

echo str_repeat('=', 68) . "\n";
echo "EduJuego - diagnostico de latencia fija\n";
echo str_repeat('=', 68) . "\n\n";

echo "Configuracion actual\n";
echo "  db.host = '" . $db['host'] . "'\n";
echo "  db.port = '" . (isset($db['port']) ? $db['port'] : '3306') . "'\n\n";

// ---------------------------------------------------------------------
// 1. Resolucion de nombres
// ---------------------------------------------------------------------

echo "1. Resolucion de nombres\n";

foreach (array('localhost', '127.0.0.1', $db['host']) as $host) {
    $result = measure(3, function () use ($host) {
        gethostbyname($host);
    });
    show("gethostbyname('{$host}')", $result);
}
echo "\n";

// ---------------------------------------------------------------------
// 2. Conexion a MySQL
// ---------------------------------------------------------------------

echo "2. Conexion a MySQL (esto es lo que hace PHP en CADA peticion)\n";

$port = isset($db['port']) ? $db['port'] : '3306';
$charset = isset($db['charset']) ? $db['charset'] : 'utf8mb4';

$variants = array(
    'host configurado (' . $db['host'] . ')' => $db['host'],
    '127.0.0.1 (IPv4 explicito)'             => '127.0.0.1',
    'localhost'                              => 'localhost',
);

$best = null;
$bestTime = null;

foreach ($variants as $label => $host) {
    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $db['database'] . ';charset=' . $charset;
    $result = measure(5, function () use ($dsn, $db) {
        $pdo = new PDO($dsn, $db['username'], $db['password'], array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10,
        ));
        $pdo = null;
    });
    show($label, $result);

    if (!isset($result['error']) && ($bestTime === null || $result['media'] < $bestTime)) {
        $bestTime = $result['media'];
        $best = $host;
    }
}
echo "\n";

// ---------------------------------------------------------------------
// 3. Consultas, ya conectados
// ---------------------------------------------------------------------

echo "3. Consultas con la conexion ya abierta\n";

try {
    $dsn = 'mysql:host=' . $db['host'] . ';port=' . $port . ';dbname=' . $db['database'] . ';charset=' . $charset;
    $pdo = new PDO($dsn, $db['username'], $db['password'], array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));

    show('SELECT 1', measure(10, function () use ($pdo) {
        $pdo->query('SELECT 1')->fetchColumn();
    }));

    show('SELECT de system_settings', measure(10, function () use ($pdo) {
        $pdo->query('SELECT * FROM system_settings')->fetchAll();
    }));

    show('SELECT de world_presence', measure(10, function () use ($pdo) {
        $pdo->query('SELECT * FROM world_presence')->fetchAll();
    }));

    show('UPDATE en world_presence', measure(10, function () use ($pdo) {
        $pdo->exec('UPDATE world_presence SET updated_at = NOW() WHERE student_id = 0');
    }));
} catch (Exception $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}
echo "\n";

// ---------------------------------------------------------------------
// 4. Sesiones
// ---------------------------------------------------------------------

echo "4. Almacenamiento de sesiones\n";
$savePath = ini_get('session.save_path');
echo "  session.save_path = " . ($savePath !== '' ? $savePath : '(temporal del sistema)') . "\n";

$testDir = $savePath !== '' && is_dir($savePath) ? $savePath : sys_get_temp_dir();
show('escribir y borrar un archivo ahi', measure(10, function () use ($testDir) {
    $file = $testDir . '/eb-latencia-' . mt_rand() . '.tmp';
    file_put_contents($file, str_repeat('x', 512));
    @unlink($file);
}));
echo "\n";

// ---------------------------------------------------------------------
// 5. HTTP contra el propio servidor
// ---------------------------------------------------------------------

echo "5. HTTP contra el propio servidor\n";

if (function_exists('curl_init')) {
    $targets = array(
        'http://localhost/edujuego/public/login',
        'http://127.0.0.1/edujuego/public/login',
    );

    foreach ($targets as $target) {
        $result = measure(5, function () use ($target) {
            $ch = curl_init($target);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_HTTPHEADER     => array('Host: app.ejemplo.edu.ec'),
            ));
            curl_exec($ch);
            curl_close($ch);
        });
        show(str_replace('/edujuego/public/login', '', $target), $result);
    }

    // Un archivo estatico no pasa por PHP: separa IIS de la aplicacion.
    $result = measure(5, function () {
        $ch = curl_init('http://127.0.0.1/edujuego/public/assets/css/edujuego.css');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => array('Host: app.ejemplo.edu.ec'),
        ));
        curl_exec($ch);
        curl_close($ch);
    });
    show('archivo estatico (sin PHP)', $result);
} else {
    echo "  (curl no disponible)\n";
}

// ---------------------------------------------------------------------
// 6. Peticion autenticada, con desglose
// ---------------------------------------------------------------------

echo "\n6. Peticion autenticada con desglose de tiempos\n";
echo "   (/login responde rapido pero la prueba de carga medía ~1100 ms:\n";
echo "    aqui se ve en que tramo se va el tiempo)\n\n";

if (function_exists('curl_init')) {
    $base = 'http://127.0.0.1/edujuego/public';
    $jar  = ROOT_PATH . '/storage/bench/diag-cookies.txt';
    @unlink($jar);
    if (!is_dir(dirname($jar))) { @mkdir(dirname($jar), 0777, true); }

    $mkcurl = function ($url) use ($jar) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR      => $jar,
            CURLOPT_COOKIEFILE     => $jar,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => array('Host: app.ejemplo.edu.ec'),
        ));
        return $ch;
    };

    $breakdown = function ($ch, $label) {
        curl_exec($ch);
        $info = curl_getinfo($ch);
        printf("  %-34s total %7.1f ms\n", $label, $info['total_time'] * 1000);
        printf("      dns %6.1f | conexion %6.1f | envio %6.1f | ESPERA DEL SERVIDOR %7.1f\n",
            $info['namelookup_time'] * 1000,
            ($info['connect_time'] - $info['namelookup_time']) * 1000,
            ($info['pretransfer_time'] - $info['connect_time']) * 1000,
            ($info['starttransfer_time'] - $info['pretransfer_time']) * 1000);
        curl_close($ch);
        return $info;
    };

    // Acceso
    $ch = $mkcurl($base . '/login');
    $html = curl_exec($ch);
    curl_close($ch);

    if (preg_match('/name="_token"\s+value="([^"]+)"/', (string) $html, $m)) {
        $ch = $mkcurl($base . '/login');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
            '_token'   => $m[1],
            'cedula'   => 'CAMBIAR_CLAVE',
            'password' => 'CAMBIAR_CLAVE',
        )));
        $breakdown($ch, 'POST /login (acceso)');

        // Tablero autenticado
        for ($i = 0; $i < 3; $i++) {
            $breakdown($mkcurl($base . '/estudiante'), 'GET /estudiante (con sesion)');
        }

        // Mundo y sincronizacion
        $ch = $mkcurl($base . '/estudiante/mundo');
        $worldHtml = curl_exec($ch);
        curl_close($ch);

        if (preg_match('/data-token="([^"]+)"/', (string) $worldHtml, $wm)) {
            $ch = $mkcurl($base . '/estudiante/mundo/estado');
            $breakdown($ch, 'GET /mundo/estado');

            for ($i = 0; $i < 5; $i++) {
                $ch = $mkcurl($base . '/estudiante/mundo/sync');
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
                    '_token' => $wm[1],
                    'x' => 1, 'y' => 0, 'z' => 1, 'rot' => 0, 'state' => 'walk',
                )));
                $breakdown($ch, 'POST /mundo/sync');
            }
        } else {
            echo "  (no se pudo abrir el mundo)\n";
        }

        // Salida
        $ch = $mkcurl($base . '/estudiante/mundo/salir');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, '');
        curl_exec($ch);
        curl_close($ch);
    } else {
        echo "  (no se pudo leer el token del formulario)\n";
    }

    @unlink($jar);

    echo "\n  Lectura del desglose:\n";
    echo "    ESPERA DEL SERVIDOR alta -> el tiempo se va dentro de PHP.\n";
    echo "    dns o conexion altas     -> el retardo es de red o de IIS.\n";
    echo "    envio alto en los POST   -> negociacion 'Expect: 100-continue'.\n";
}

// ---------------------------------------------------------------------
// Conclusiones
// ---------------------------------------------------------------------

echo "\n" . str_repeat('=', 68) . "\n";
echo "COMO LEERLO\n";
echo str_repeat('=', 68) . "\n\n";

echo "Conexion a MySQL cercana a 1000 ms\n";
echo "  -> Es la causa. En Windows, conectar a 'localhost' intenta\n";
echo "     primero IPv6 (::1) y espera a que expire antes de usar IPv4.\n";
echo "     Solucion: poner 127.0.0.1 en config/config.php.\n\n";

echo "Archivo estatico tambien cercano a 1000 ms\n";
echo "  -> El retardo esta en IIS o en la red local, no en PHP.\n";
echo "     Revisar modulos de IIS y antivirus con inspeccion HTTP.\n\n";

echo "Solo el HTTP con PHP es lento, MySQL y estaticos rapidos\n";
echo "  -> El retardo esta en el arranque de PHP: revisar FastCGI\n";
echo "     (PHP_FCGI_MAX_REQUESTS) y las extensiones cargadas.\n\n";

if ($best !== null && $best !== $db['host']) {
    echo str_repeat('-', 68) . "\n";
    echo "RECOMENDACION\n";
    echo str_repeat('-', 68) . "\n";
    printf("El host '%s' conecta mas rapido que el configurado ('%s').\n", $best, $db['host']);
    printf("Cambiar en config/config.php:  'host' => '%s',\n", $best);
}
