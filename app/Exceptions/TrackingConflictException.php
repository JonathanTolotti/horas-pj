<?php

namespace App\Exceptions;

use App\Models\ActiveTracking;
use Exception;

/**
 * Já existe um cronômetro ativo, iniciado em outro aparelho ou na web.
 */
class TrackingConflictException extends Exception
{
    public function __construct(public readonly ActiveTracking $active)
    {
        parent::__construct('Já existe um cronômetro ativo, iniciado em outro aparelho.');
    }
}
