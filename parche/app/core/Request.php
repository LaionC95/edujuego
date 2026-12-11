<?php
/**
 * Encapsula la peticion HTTP. Toda entrada del usuario pasa por aqui.
 */
namespace App\Core;

class Request
{
    private $get;
    private $post;
    private $server;
    private $files;
    private $params = array();
    private $json = null;

    public function __construct()
    {
        $this->get    = $_GET;
        $this->post   = $_POST;
        $this->server = $_SERVER;
        $this->files  = $_FILES;
    }

    public function method()
    {
        $method = isset($this->server['REQUEST_METHOD']) ? strtoupper($this->server['REQUEST_METHOD']) : 'GET';
        if ($method === 'POST' && isset($this->post['_method'])) {
            $override = strtoupper($this->post['_method']);
            if (in_array($override, array('PUT', 'PATCH', 'DELETE'), true)) {
                return $override;
            }
        }
        return $method;
    }

    /** Ruta relativa, sin querystring ni subdirectorio base. */
    public function path()
    {
        $uri = isset($this->server['REQUEST_URI']) ? $this->server['REQUEST_URI'] : '/';
        $uri = parse_url($uri, PHP_URL_PATH);
        $base = Config::basePath();
        if ($base !== '' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim((string) $uri, '/');
        return $uri === '/' ? '/' : rtrim($uri, '/');
    }

    public function isPost()
    {
        return $this->method() === 'POST';
    }

    public function isAjax()
    {
        return isset($this->server['HTTP_X_REQUESTED_WITH'])
            && strtolower($this->server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function wantsJson()
    {
        if ($this->isAjax()) {
            return true;
        }
        return isset($this->server['HTTP_ACCEPT']) && strpos($this->server['HTTP_ACCEPT'], 'application/json') !== false;
    }

    /** Cuerpo JSON decodificado (para peticiones fetch). */
    public function json($key = null, $default = null)
    {
        if ($this->json === null) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            $this->json = is_array($decoded) ? $decoded : array();
        }
        if ($key === null) {
            return $this->json;
        }
        return array_key_exists($key, $this->json) ? $this->json[$key] : $default;
    }

    public function input($key, $default = null)
    {
        if (array_key_exists($key, $this->post)) {
            return is_string($this->post[$key]) ? trim($this->post[$key]) : $this->post[$key];
        }
        if (array_key_exists($key, $this->get)) {
            return is_string($this->get[$key]) ? trim($this->get[$key]) : $this->get[$key];
        }
        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }
        return $default;
    }

    public function query($key, $default = null)
    {
        return array_key_exists($key, $this->get) ? trim((string) $this->get[$key]) : $default;
    }

    public function int($key, $default = 0)
    {
        $value = $this->input($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool($key)
    {
        $value = $this->input($key, 0);
        return in_array((string) $value, array('1', 'true', 'on', 'si', 'yes'), true);
    }

    public function all()
    {
        return array_merge($this->get, $this->post, $this->json());
    }

    public function file($key)
    {
        return isset($this->files[$key]) ? $this->files[$key] : null;
    }

    /** Parametros extraidos de la ruta: /nivel/{id} */
    public function setParams(array $params)
    {
        $this->params = $params;
    }

    public function param($key, $default = null)
    {
        return isset($this->params[$key]) ? $this->params[$key] : $default;
    }

    public function paramInt($key, $default = 0)
    {
        $value = $this->param($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    public function fullUrl()
    {
        return $this->path();
    }
}
