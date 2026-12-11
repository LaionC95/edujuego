<?php
/**
 * EduJuego World - Prueba de concurrencia de /sync.
 *
 * Mide que ocurre cuando N estudiantes sincronizan a la vez contra el
 * servidor REAL. No simula: inicia sesion de verdad, entra al mundo de
 * verdad y sondea de verdad.
 *
 * Ejecutar EN EL SERVIDOR:
 *   C:\PHP74\php.exe database\world-bench.php
 *
 * Opciones:
 *   --url=https://app.ejemplo.edu.ec/edujuego/public
 *   --clientes=25          numero de sesiones concurrentes
 *   --segundos=20          duracion de la prueba
 *   --hz=4                 sincronizaciones por segundo y cliente
 *   --cuentas=cedulas.txt  una por linea: "cedula" o "cedula:contrasena"
 *   --host=app.ejemplo.edu.ec   cabecera Host, para ir directo al
 *                          origen con --url=http://localhost/... y
 *                          saltarse Cloudflare
 *   --debug                guarda las respuestas en storage\bench y
 *                          muestra el estado de las cookies
 *
 * Sin --cuentas usa las cuentas de prueba sembradas.
 *
 * IMPORTANTE: ejecutar fuera del horario de clase. Deja presencias en
 * world_presence que se purgan solas al cabo de un minuto.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo por consola.');
}

if (!function_exists('curl_multi_init')) {
    exit("Falta la extension curl de PHP. Habilitala en php.ini (extension=curl).\n");
}

// ---------------------------------------------------------------------
// Parametros
// ---------------------------------------------------------------------

$options = getopt('', array('url::', 'clientes::', 'segundos::', 'hz::', 'cuentas::', 'host::', 'debug'));

$baseUrl  = rtrim(isset($options['url']) ? $options['url']
    : 'https://app.ejemplo.edu.ec/edujuego/public', '/');
$clients  = max(1, (int) (isset($options['clientes']) ? $options['clientes'] : 5));
$seconds  = max(5, (int) (isset($options['segundos']) ? $options['segundos'] : 15));
$hz       = max(1, min(10, (int) (isset($options['hz']) ? $options['hz'] : 4)));

// Cada entrada puede ser "cedula" (contrasena = cedula) o
// "cedula:contrasena" si el estudiante ya la cambio.
$accounts = array('CAMBIAR_CLAVE', '1305554443', '1301112223', '1304445556');
if (isset($options['cuentas']) && is_file($options['cuentas'])) {
    $lines = file($options['cuentas'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $accounts = array_values(array_filter(array_map('trim', $lines)));
}

// Cabecera Host: permite apuntar a http://localhost y saltarse
// Cloudflare por completo, que puede estar desafiando las peticiones
// automatizadas.
$hostHeader = isset($options['host']) ? $options['host'] : null;

echo str_repeat('=', 66) . "\n";
echo "EduJuego World - prueba de concurrencia\n";
echo str_repeat('=', 66) . "\n";
echo "Servidor : {$baseUrl}\n";
echo "Clientes : {$clients}\n";
echo "Duracion : {$seconds} s a {$hz} Hz por cliente\n";
echo "Cuentas  : " . count($accounts) . " disponibles\n\n";

if (count($accounts) < $clients) {
    echo "AVISO: hay menos cuentas que clientes. Se reutilizaran.\n";
    echo "       La carga sobre PHP y MySQL se mide igual, pero varios\n";
    echo "       clientes compartiran fila de presencia, asi que el\n";
    echo "       numero de jugadores visibles no sera representativo.\n\n";
}

// Las cookies NO van a la carpeta temporal del sistema: en este
// servidor es C:\Windows\Temp, con permisos restrictivos. Si curl no
// puede escribir el archivo, las cookies se pierden entre peticiones,
// cada llamada arranca una sesion nueva y el acceso falla sin mensaje.
$tempDir = __DIR__ . '/../storage/bench';
if (!is_dir($tempDir)) { @mkdir($tempDir, 0777, true); }

$probe = $tempDir . '/escritura.tmp';
if (!is_dir($tempDir) || @file_put_contents($probe, 'x') === false) {
    echo "ERROR: no se puede escribir en {$tempDir}\n";
    echo "       Las cookies de sesion se guardan ahi. Sin escritura, la\n";
    echo "       prueba no puede mantener la sesion iniciada.\n\n";
    echo "       Solucion:\n";
    echo "         icacls \"" . realpath(__DIR__ . '/..') . "\storage\" /grant \"%USERNAME%:(OI)(CI)M\"\n";
    exit(1);
}
@unlink($probe);

$debug = isset($options['debug']);

// ---------------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------------

function newCurl($url, $cookieJar)
{
    global $hostHeader;

    $ch = curl_init($url);
    if ($hostHeader) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Host: ' . $hostHeader));
    }
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $cookieJar,
        CURLOPT_COOKIEFILE     => $cookieJar,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,   // certificado interno
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERAGENT      => 'EduJuegoBench/1.0',
    ));
    return $ch;
}

/**
 * Motivo real del fallo, leido de la propia respuesta.
 * Decir "credenciales rechazadas" sin mirar el mensaje del servidor
 * hace perder el tiempo: el motivo puede ser el token, el control de
 * intentos o un desafio de Cloudflare.
 */
function failureReason($html)
{
    $html = (string) $html;

    if (stripos($html, 'Just a moment') !== false
        || stripos($html, 'cf-browser-verification') !== false
        || stripos($html, 'Attention Required') !== false) {
        return 'Cloudflare esta desafiando la peticion (usar --host para ir directo al origen)';
    }

    // Mensaje de error mostrado por la aplicacion.
    if (preg_match('/alert-danger[^>]*>.*?<div>(.*?)<\/div>/s', $html, $m)) {
        return trim(strip_tags($m[1]));
    }
    if (preg_match('/alert-danger[^>]*>(.*?)<\/div>/s', $html, $m)) {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($m[1])));
        if ($text !== '') { return $text; }
    }

    if (stripos($html, 'name="password"') !== false) {
        return 'volvio al formulario de acceso sin mensaje visible';
    }
    if (trim($html) === '') {
        return 'respuesta vacia del servidor';
    }
    return 'respuesta inesperada (' . strlen($html) . ' bytes)';
}

/** Extrae el token CSRF de un formulario. */
function extractToken($html)
{
    if (preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    if (preg_match('/name="_token"\s+content="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return null;
}

// ---------------------------------------------------------------------
// Fase 1: iniciar sesion y entrar al mundo
// ---------------------------------------------------------------------

echo "1. Iniciando sesion y entrando al mundo...\n";

$sessions = array();
$loginFailures = 0;

$blocked = false;

for ($i = 0; $i < $clients; $i++) {
    $entry = $accounts[$i % count($accounts)];
    $parts = explode(':', $entry, 2);
    $cedula = trim($parts[0]);
    $password = isset($parts[1]) ? trim($parts[1]) : $cedula;

    if ($blocked) {
        break;
    }

    // Pausa entre accesos: el sistema tiene control de intentos y
    // encadenar 25 accesos seguidos lo dispara.
    if ($i > 0) { usleep(1300000); }
    $jar = $tempDir . '/cookies-' . $i . '.txt';
    @unlink($jar);

    // Formulario de acceso: hace falta el token CSRF.
    $ch = newCurl($baseUrl . '/login', $jar);
    $html = curl_exec($ch);
    curl_close($ch);

    $token = extractToken((string) $html);
    if (!$token) {
        echo "   Cliente {$i}: no se pudo leer el token del formulario"
            . " (" . failureReason($html) . ")\n";
        $loginFailures++;
        continue;
    }

    // El acceso se hace SIN seguir redirecciones. Seguirlas
    // automaticamente ocultaba el paso decisivo: si el POST devuelve un
    // 302 hacia el tablero, el acceso funciono y el problema esta
    // despues; si devuelve 302 hacia /login o un 200 con formulario, el
    // problema es el acceso mismo.
    $ch = newCurl($baseUrl . '/login', $jar);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
        '_token'   => $token,
        'cedula'   => $cedula,
        'password' => $password,
    )));
    $raw = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $headers = substr($raw, 0, $headerSize);
    $response = substr($raw, $headerSize);

    preg_match('/^Location:\s*(.+)$/mi', $headers, $loc);
    $location = isset($loc[1]) ? trim($loc[1]) : null;

    preg_match_all('/^Set-Cookie:\s*(.+)$/mi', $headers, $setCookies);
    $cookiesReceived = isset($setCookies[1]) ? $setCookies[1] : array();

    if ($debug) {
        echo "   [debug] POST /login -> HTTP {$status}\n";
        echo "   [debug] Location: " . ($location ? $location : '(ninguna)') . "\n";
        echo "   [debug] Set-Cookie recibidas: " . count($cookiesReceived) . "\n";
        foreach ($cookiesReceived as $cookie) {
            echo "           " . substr($cookie, 0, 110) . "\n";
        }
        @file_put_contents($tempDir . '/cabeceras-login-' . $i . '.txt', $headers);
    }

    // Un 302 hacia el tablero significa acceso correcto.
    $loginOk = ($status === 302 || $status === 303)
        && $location !== null
        && strpos($location, '/login') === false;

    if (!$loginOk) {
        // Motivo real: el mensaje flash aparece al cargar /login.
        $ch = newCurl($baseUrl . '/login', $jar);
        $loginPage = (string) curl_exec($ch);
        curl_close($ch);

        $reason = failureReason($loginPage);
        if ($status === 200 && strpos((string) $response, 'name="password"') === false) {
            $reason = 'respuesta HTTP 200 inesperada';
        }

        echo "   Cliente {$i} ({$cedula}): acceso rechazado - {$reason}\n";
        if ($debug) {
            @file_put_contents($tempDir . '/respuesta-login-' . $i . '.html', $loginPage);
            echo "   [debug] pagina guardada en storage\\bench\\respuesta-login-{$i}.html\n";
        }

        $loginFailures++;
        if (stripos($reason, 'bloque') !== false || stripos($reason, 'intent') !== false) {
            echo "\n   AVISO: control de intentos activado. Esperar unos minutos.\n";
            $blocked = true;
        }
        continue;
    }

    if ($debug) {
        echo "   [debug] acceso CORRECTO, redirige a {$location}\n";
    }

    // ¿Sobrevive la sesion al siguiente salto? Aqui se separa un fallo
    // de acceso de un fallo de persistencia de la sesion.
    $ch = newCurl($baseUrl . '/estudiante', $jar);
    $dashboard = (string) curl_exec($ch);
    $dashUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if (strpos($dashUrl, '/login') !== false) {
        echo "   Cliente {$i} ({$cedula}): el acceso funciono, pero la sesion\n";
        echo "      no sobrevive a la siguiente peticion. La cookie que emite\n";
        echo "      el servidor no se esta reutilizando.\n";
        if ($debug) {
            $jarNow = is_file($jar) ? file_get_contents($jar) : '';
            echo "   [debug] contenido del cookie jar:\n";
            foreach (explode("\n", $jarNow) as $line) {
                if (trim($line) !== '' && $line[0] !== '#') {
                    echo "           " . substr($line, 0, 120) . "\n";
                }
            }
        }
        $loginFailures++;
        $blocked = true;
        continue;
    }

    // Pantalla del mundo: de ahi sale el token que usa /sync.
    $ch = newCurl($baseUrl . '/estudiante/mundo', $jar);
    $worldHtml = curl_exec($ch);
    curl_close($ch);

    if (!preg_match('/data-token="([^"]+)"/', (string) $worldHtml, $m)) {
        echo "   Cliente {$i}: acceso correcto, pero no se pudo abrir el mundo"
            . " (" . failureReason($worldHtml) . ")\n";
        $loginFailures++;
        continue;
    }
    $worldToken = $m[1];

    // Alta de presencia.
    $ch = newCurl($baseUrl . '/estudiante/mundo/estado', $jar);
    $bootstrap = json_decode((string) curl_exec($ch), true);
    curl_close($ch);

    if (!$bootstrap || empty($bootstrap['ok'])) {
        echo "   Cliente {$i}: bootstrap fallido"
            . ($bootstrap && isset($bootstrap['error']) ? ' (' . $bootstrap['error'] . ')' : '') . "\n";
        $loginFailures++;
        continue;
    }

    $sessions[] = array(
        'jar'    => $jar,
        'token'  => $worldToken,
        'cedula' => $cedula,
        'x'      => mt_rand(-200, 200) / 10,
        'z'      => mt_rand(-200, 200) / 10,
    );
}

$active = count($sessions);
echo "   Sesiones activas: {$active} de {$clients}";
echo $loginFailures ? " ({$loginFailures} fallidas)\n\n" : "\n\n";

if (!$active) {
    exit("No se pudo iniciar ninguna sesion. Revisar la URL y las cuentas.\n");
}

// ---------------------------------------------------------------------
// Fase 2: sondeo concurrente
// ---------------------------------------------------------------------

echo "2. Sondeando durante {$seconds} segundos...\n";

$latencies = array();
$waitTimes = array();
$connectTimes = array();
$errors = 0;
$requests = 0;
$httpCodes = array();
$startedAt = microtime(true);
$interval = 1.0 / $hz;

while ((microtime(true) - $startedAt) < $seconds) {
    $cycleStart = microtime(true);
    $multi = curl_multi_init();
    $handles = array();

    foreach ($sessions as $index => &$session) {
        // Movimiento simulado: circulo alrededor del punto inicial.
        $angle = (microtime(true) + $index) * 0.8;
        $session['x'] = max(-45, min(45, $session['x'] + cos($angle) * 0.4));
        $session['z'] = max(-45, min(45, $session['z'] + sin($angle) * 0.4));

        $ch = newCurl($baseUrl . '/estudiante/mundo/sync', $session['jar']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
            '_token' => $session['token'],
            'x'      => round($session['x'], 2),
            'y'      => 0,
            'z'      => round($session['z'], 2),
            'rot'    => round($angle, 3),
            'state'  => 'walk',
        )));
        curl_multi_add_handle($multi, $ch);
        $handles[] = array('ch' => $ch, 'start' => microtime(true));
    }
    unset($session);

    $running = null;
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.05);
    } while ($running > 0);

    foreach ($handles as $handle) {
        $body = curl_multi_getcontent($handle['ch']);
        $info = curl_getinfo($handle['ch']);
        $code = (int) $info['http_code'];
        $time = $info['total_time'] * 1000;

        // Desglose: separa el tiempo dentro de PHP del tiempo de red.
        $waitTimes[] = ($info['starttransfer_time'] - $info['pretransfer_time']) * 1000;
        $connectTimes[] = $info['connect_time'] * 1000;

        $requests++;
        $latencies[] = $time;
        $httpCodes[$code] = isset($httpCodes[$code]) ? $httpCodes[$code] + 1 : 1;

        $data = json_decode((string) $body, true);
        if ($code !== 200 || !$data || empty($data['ok'])) {
            $errors++;
        }

        curl_multi_remove_handle($multi, $handle['ch']);
        curl_close($handle['ch']);
    }
    curl_multi_close($multi);

    $elapsed = microtime(true) - $cycleStart;
    if ($elapsed < $interval) {
        usleep((int) (($interval - $elapsed) * 1000000));
    }

    echo '.';
}
echo "\n\n";

// ---------------------------------------------------------------------
// Fase 3: impacto sobre el resto de EduJuego
// ---------------------------------------------------------------------

echo "3. Midiendo el resto de EduJuego durante la carga...\n";

$pageLatencies = array();
for ($i = 0; $i < 5; $i++) {
    $start = microtime(true);
    $ch = newCurl($baseUrl . '/estudiante', $sessions[0]['jar']);
    curl_exec($ch);
    curl_close($ch);
    $pageLatencies[] = (microtime(true) - $start) * 1000;
    usleep(200000);
}

// ---------------------------------------------------------------------
// Fase 4: cerrar
// ---------------------------------------------------------------------

foreach ($sessions as $session) {
    $ch = newCurl($baseUrl . '/estudiante/mundo/salir', $session['jar']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, '');
    curl_exec($ch);
    curl_close($ch);
    @unlink($session['jar']);
}

// ---------------------------------------------------------------------
// Resultados
// ---------------------------------------------------------------------

sort($latencies);
$count = count($latencies);
$average = $count ? array_sum($latencies) / $count : 0;
$p50 = $count ? $latencies[(int) ($count * 0.50)] : 0;
$p95 = $count ? $latencies[(int) min($count - 1, $count * 0.95)] : 0;
$max = $count ? $latencies[$count - 1] : 0;
$rps = $seconds > 0 ? $requests / $seconds : 0;

echo str_repeat('=', 66) . "\n";
echo "RESULTADOS\n";
echo str_repeat('=', 66) . "\n\n";

printf("Clientes concurrentes  : %d\n", $active);
printf("Peticiones totales     : %d\n", $requests);
printf("Peticiones por segundo : %.1f\n\n", $rps);

printf("Latencia media         : %7.1f ms\n", $average);
printf("Mediana (p50)          : %7.1f ms\n", $p50);
printf("Percentil 95           : %7.1f ms\n", $p95);
printf("Maxima                 : %7.1f ms\n\n", $max);

$avgWait = $waitTimes ? array_sum($waitTimes) / count($waitTimes) : 0;
$avgConnect = $connectTimes ? array_sum($connectTimes) / count($connectTimes) : 0;

printf("De esa latencia:\n");
printf("  esperando al servidor (PHP) : %7.1f ms\n", $avgWait);
printf("  conexion y red              : %7.1f ms\n", $avgConnect);
printf("  resto (envio, cierre)       : %7.1f ms\n\n", max(0, $average - $avgWait - $avgConnect));

printf("Errores                : %d (%.1f%%)\n", $errors, $requests ? $errors * 100 / $requests : 0);
echo "Codigos HTTP           : ";
foreach ($httpCodes as $code => $times) { echo "{$code}={$times} "; }
echo "\n\n";

printf("Tablero del estudiante durante la carga: %.0f ms de media\n",
    array_sum($pageLatencies) / max(1, count($pageLatencies)));
echo "  (detalle: " . implode(' ms, ', array_map(function ($v) {
    return (int) $v;
}, $pageLatencies)) . " ms)\n\n";

echo str_repeat('-', 66) . "\n";
echo "COMO LEER ESTO\n";
echo str_repeat('-', 66) . "\n";
echo "Latencia p95 por debajo de 300 ms  -> el mundo se sentira fluido.\n";
echo "Entre 300 y 800 ms                 -> jugable, con tirones al ver\n";
echo "                                      moverse a los demas.\n";
echo "Por encima de 800 ms               -> hay un cuello de botella.\n\n";
echo "El tablero del estudiante es la prueba del bloqueo de sesion: si\n";
echo "tarda mas de 1 segundo mientras el mundo sondea, la sesion se esta\n";
echo "serializando y el resto de EduJuego lo sufre.\n\n";
echo "Errores 409 son normales si una sesion caduco durante la prueba.\n";
echo "Errores 500 no lo son: revisar storage\\logs.\n";
