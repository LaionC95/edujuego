<?php
/**
 * Salida HTTP: HTML, JSON, redirecciones y descargas.
 */
namespace App\Core;

class Response
{
    public static function json($data, $status = 200)
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        return null;
    }

    public static function redirect($path, $status = 302)
    {
        if (strpos($path, 'http') === 0) {
            $url = $path;
        } else {
            $url = Config::basePath() . $path;

            // Se emite la URL ABSOLUTA con el esquema correcto.
            //
            // Con una cabecera Location relativa, IIS la expande usando
            // el esquema con el que RECIBIO la peticion. Detras de un
            // proxy TLS (Cloudflare) el origen recibe HTTP, asi que IIS
            // generaba "http://..." aunque el usuario navegue por HTTPS.
            // Resultado: un salto extra en cada redireccion y, como la
            // cookie de sesion esta marcada Secure, el navegador no la
            // envia en ese salto.
            $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : null;
            if ($host && preg_match('/^[A-Za-z0-9.\-:]+$/', $host)) {
                $url = self::scheme() . '://' . $host . $url;
            }
        }

        if (!headers_sent()) {
            http_response_code($status);
            header('Location: ' . $url);
        }
        exit;
    }

    /** Esquema real de la peticion, tenga o no un proxy delante. */
    public static function scheme()
    {
        if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
            return 'https';
        }
        // Cabeceras que anaden los proxys inversos y las CDN.
        $forwarded = array('HTTP_X_FORWARDED_PROTO', 'HTTP_X_FORWARDED_SCHEME', 'HTTP_CF_VISITOR');
        foreach ($forwarded as $header) {
            if (!empty($_SERVER[$header]) && stripos($_SERVER[$header], 'https') !== false) {
                return 'https';
            }
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return 'https';
        }
        return 'http';
    }

    public static function download($content, $filename, $mime = 'text/csv')
    {
        if (!headers_sent()) {
            header('Content-Type: ' . $mime . '; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
            header('Content-Length: ' . strlen($content));
            header('Cache-Control: no-store');
        }
        echo $content;
        exit;
    }

    public static function status($code)
    {
        if (!headers_sent()) {
            http_response_code($code);
        }
    }
}
