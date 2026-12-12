<?php

namespace App\Exceptions;

use Exception;

class SlotUnavailableException extends Exception
{
    public function __construct(string $message = 'Este horário não está mais disponível. Escolha outro.')
    {
        parent::__construct($message);
    }
}
