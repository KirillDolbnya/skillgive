<?php

namespace App\Exceptions;

class CannotBlockSelfException extends DomainException
{
    public function __construct(string $message = 'Вы не можете заблокировать себя!', int $code = 422)
    {
        parent::__construct($message, $code);
    }
}
