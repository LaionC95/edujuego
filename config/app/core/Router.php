<?php
/**
 * Router con soporte de parametros {id}, middlewares por ruta y
 * agrupacion por prefijo. Preparado para montar /api/v1 mas adelante.
 */
namespace App\Core;

class Router
{
    private $routes = array();
    private $groupStack = array();

    public function get($path, $action, array $middlewares = array())
    {
        return $this->add('GET', $path, $action, $middlewares);
    }

    public function post($path, $action, array $middlewares = array())
    {
        return $this->add('POST', $path, $action, $middlewares);
    }

    public function any(array $methods, $path, $action, array $middlewares = array())
    {
        foreach ($methods as $method) {
            $this->add($method, $path, $action, $middlewares);
        }
        return $this;
    }

    /** Agrupa rutas con prefijo y middlewares comunes. */
    public function group($prefix, array $middlewares, callable $callback)
    {
        $this->groupStack[] = array('prefix' => $prefix, 'middlewares' => $middlewares);
        $callback($this);
        array_pop($this->groupStack);
        return $this;
    }

    private function add($method, $path, $action, array $middlewares)
    {
        $prefix = '';
        $stackMiddlewares = array();
        foreach ($this->groupStack as $group) {
            $prefix .= $group['prefix'];
            $stackMiddlewares = array_merge($stackMiddlewares, $group['middlewares']);
        }
        $fullPath = $prefix . $path;
        $fullPath = $fullPath === '' ? '/' : $fullPath;

        $this->routes[] = array(
            'method'      => $method,
            'path'        => $fullPath,
            'regex'       => $this->toRegex($fullPath),
            'action'      => $action,
            'middlewares' => array_merge($stackMiddlewares, $middlewares),
        );
        return $this;
    }

    private function toRegex($path)
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#u';
    }

    /**
     * Resuelve y ejecuta la ruta. Devuelve false si no hay coincidencia.
     */
    public function dispatch(Request $request)
    {
        $path = $request->path();
        $method = $request->method();
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }

            $params = array();
            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $params[$key] = $value;
                }
            }
            $request->setParams($params);

            // Cadena de middlewares: cualquiera puede cortar la peticion.
            foreach ($route['middlewares'] as $middlewareClass) {
                $middleware = new $middlewareClass();
                if ($middleware->handle($request) === false) {
                    return true;
                }
            }

            return $this->runAction($route['action'], $request);
        }

        if ($pathMatched) {
            throw new AppException('Metodo no permitido para esta ruta.', 405);
        }
        return false;
    }

    private function runAction($action, Request $request)
    {
        if (is_callable($action)) {
            call_user_func($action, $request);
            return true;
        }
        list($class, $method) = explode('@', $action);
        $class = 'App\\Controllers\\' . $class;
        if (!class_exists($class)) {
            throw new AppException('Controlador no encontrado: ' . $class, 500);
        }
        $controller = new $class();
        if (!method_exists($controller, $method)) {
            throw new AppException('Accion no encontrada: ' . $class . '@' . $method, 500);
        }
        $controller->$method($request);
        return true;
    }

    public function routes()
    {
        return $this->routes;
    }
}
