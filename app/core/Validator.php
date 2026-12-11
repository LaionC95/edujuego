<?php
/**
 * Validacion de entrada en el SERVIDOR. La validacion del navegador
 * es solo comodidad para el usuario, nunca una medida de seguridad.
 */
namespace App\Core;

class Validator
{
    private $data;
    private $errors = array();

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data)
    {
        return new self($data);
    }

    private function value($field)
    {
        return isset($this->data[$field]) ? $this->data[$field] : null;
    }

    public function required($field, $label)
    {
        $value = $this->value($field);
        if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && !$value)) {
            $this->errors[$field] = $label . ' es obligatorio.';
        }
        return $this;
    }

    public function maxLength($field, $max, $label)
    {
        $value = (string) $this->value($field);
        if ($value !== '' && mb_strlen($value) > $max) {
            $this->errors[$field] = $label . ' no puede superar ' . $max . ' caracteres.';
        }
        return $this;
    }

    public function minLength($field, $min, $label)
    {
        $value = (string) $this->value($field);
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->errors[$field] = $label . ' debe tener al menos ' . $min . ' caracteres.';
        }
        return $this;
    }

    public function integer($field, $label, $min = null, $max = null)
    {
        $value = $this->value($field);
        if ($value === null || $value === '') {
            return $this;
        }
        if (!is_numeric($value) || (string) (int) $value !== (string) $value) {
            $this->errors[$field] = $label . ' debe ser un numero entero.';
            return $this;
        }
        $int = (int) $value;
        if ($min !== null && $int < $min) {
            $this->errors[$field] = $label . ' debe ser mayor o igual a ' . $min . '.';
        }
        if ($max !== null && $int > $max) {
            $this->errors[$field] = $label . ' debe ser menor o igual a ' . $max . '.';
        }
        return $this;
    }

    public function decimal($field, $label, $min = null, $max = null)
    {
        $value = $this->value($field);
        if ($value === null || $value === '') {
            return $this;
        }
        if (!is_numeric($value)) {
            $this->errors[$field] = $label . ' debe ser un numero.';
            return $this;
        }
        $num = (float) $value;
        if ($min !== null && $num < $min) {
            $this->errors[$field] = $label . ' debe ser mayor o igual a ' . $min . '.';
        }
        if ($max !== null && $num > $max) {
            $this->errors[$field] = $label . ' debe ser menor o igual a ' . $max . '.';
        }
        return $this;
    }

    public function in($field, array $allowed, $label)
    {
        $value = $this->value($field);
        if ($value !== null && $value !== '' && !in_array((string) $value, $allowed, true)) {
            $this->errors[$field] = $label . ' contiene un valor no permitido.';
        }
        return $this;
    }

    public function date($field, $label)
    {
        $value = $this->value($field);
        if ($value === null || $value === '') {
            return $this;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        if (!$d || $d->format('Y-m-d') !== $value) {
            $this->errors[$field] = $label . ' no es una fecha valida.';
        }
        return $this;
    }

    public function email($field, $label)
    {
        $value = $this->value($field);
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $label . ' no es un correo valido.';
        }
        return $this;
    }

    /** Cedula ecuatoriana: 10 digitos con digito verificador modulo 10. */
    public function cedula($field, $label)
    {
        $value = (string) $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!self::isValidCedula($value)) {
            $this->errors[$field] = $label . ' no es una cedula valida.';
        }
        return $this;
    }

    public static function isValidCedula($cedula)
    {
        $cedula = trim($cedula);
        if (!preg_match('/^[0-9]{10}$/', $cedula)) {
            return false;
        }
        $province = (int) substr($cedula, 0, 2);
        if ($province < 1 || ($province > 24 && $province !== 30)) {
            return false;
        }
        if ((int) $cedula[2] > 6) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $digit = (int) $cedula[$i];
            if ($i % 2 === 0) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }
        $verifier = (10 - ($sum % 10)) % 10;
        return $verifier === (int) $cedula[9];
    }

    public function custom($field, $condition, $message)
    {
        if (!$condition) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function fails()
    {
        return !empty($this->errors);
    }

    public function passes()
    {
        return empty($this->errors);
    }

    public function errors()
    {
        return $this->errors;
    }

    public function firstError()
    {
        foreach ($this->errors as $error) {
            return $error;
        }
        return null;
    }
}
