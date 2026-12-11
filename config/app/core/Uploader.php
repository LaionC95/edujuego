<?php
/**
 * Subida de archivos con validacion de MIME real, extension, tamano y
 * dimensiones. El nombre original del usuario NUNCA se reutiliza.
 */
namespace App\Core;

class Uploader
{
    private static $allowed = array(
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    );

    /**
     * @param array  $file    Elemento de $_FILES
     * @param string $folder  Subcarpeta dentro de /public/uploads
     * @return string Ruta relativa almacenable en base de datos
     * @throws AppException
     */
    public static function image($file, $folder, $maxWidth = 2560, $maxHeight = 2560)
    {
        if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new AppException('El archivo no se pudo subir (codigo ' . $file['error'] . ').');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new AppException('Origen de archivo no valido.');
        }

        $maxBytes = (int) Config::get('uploads.max_mb', 3) * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            throw new AppException('El archivo supera el tamano maximo permitido.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::$allowed[$mime])) {
            throw new AppException('Tipo de archivo no permitido.');
        }
        // SVG se rechaza por defecto: puede contener scripts.
        if ($mime === 'image/svg+xml') {
            throw new AppException('El formato SVG no esta permitido por seguridad.');
        }

        $extension = self::$allowed[$mime];

        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            throw new AppException('El archivo no es una imagen valida.');
        }
        if ($info[0] > $maxWidth || $info[1] > $maxHeight) {
            throw new AppException('Las dimensiones de la imagen superan el maximo permitido.');
        }

        $folder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
        $dir = PUBLIC_PATH . '/uploads/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new AppException('No fue posible preparar la carpeta de destino.');
        }

        $name = Security::safeFileName($extension);
        $destination = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new AppException('No fue posible guardar el archivo.');
        }
        @chmod($destination, 0644);

        return 'uploads/' . $folder . '/' . $name;
    }

    /** Elimina un archivo previamente subido (solo dentro de /uploads). */
    public static function delete($relativePath)
    {
        if (!$relativePath || strpos($relativePath, 'uploads/') !== 0 || strpos($relativePath, '..') !== false) {
            return false;
        }
        $full = PUBLIC_PATH . '/' . $relativePath;
        return is_file($full) ? @unlink($full) : false;
    }

    /** Valida un CSV subido y devuelve su ruta temporal. */
    public static function csv($file)
    {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new AppException('Debes seleccionar un archivo CSV valido.');
        }
        $maxBytes = 5 * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            throw new AppException('El archivo CSV supera los 5 MB permitidos.');
        }
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, array('csv', 'txt'), true)) {
            throw new AppException('Solo se aceptan archivos con extension .csv');
        }
        return $file['tmp_name'];
    }
}
