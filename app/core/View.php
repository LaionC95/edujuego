<?php
/**
 * Renderizador de vistas. Las vistas NO contienen SQL ni logica de
 * negocio: solo presentacion sobre los datos que reciben.
 */
namespace App\Core;

class View
{
    private static $shared = array();

    public static function share($key, $value)
    {
        self::$shared[$key] = $value;
    }

    public static function render($view, array $data = array(), $layout = 'layouts/app')
    {
        $content = self::capture($view, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        $layoutData = array_merge(self::$shared, $data, array('content' => $content));
        echo self::capture($layout, $layoutData);
    }

    public static function capture($view, array $data = array())
    {
        $file = APP_PATH . '/views/' . str_replace('..', '', $view) . '.php';
        if (!is_file($file)) {
            throw new AppException('Vista no encontrada: ' . $view, 500);
        }
        extract(array_merge(self::$shared, $data), EXTR_SKIP);
        ob_start();
        include $file;
        return ob_get_clean();
    }

    public static function partial($view, array $data = array())
    {
        echo self::capture($view, $data);
    }
}
