<?php
/**
 * Excepcion de negocio: su mensaje SI puede mostrarse al usuario.
 */
namespace App\Core;

class AppException extends \Exception
{
    protected $statusCode;

    public function __construct($message, $statusCode = 400, $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->statusCode = (int) $statusCode;
    }

    public function getStatusCode()
    {
        return $this->statusCode;
    }
}
