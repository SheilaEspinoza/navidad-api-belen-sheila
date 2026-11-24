<?php
namespace App\Exceptions;

use RuntimeException;

class ReglaNegocioException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly int $status)
    {
        parent::__construct($mensaje);
    }
}