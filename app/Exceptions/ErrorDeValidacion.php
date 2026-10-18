<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error de validación lanzado dentro de una transacción: la deshace y permite
 * responder al usuario con el mensaje del campo que falló.
 */
class ErrorDeValidacion extends RuntimeException
{
    /** @param array<string, string[]> $errores */
    public function __construct(public array $errores)
    {
        parent::__construct('Validación fallida');
    }
}