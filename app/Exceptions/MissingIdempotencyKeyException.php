<?php

namespace App\Exceptions;

use Exception;

class MissingIdempotencyKeyException extends Exception
{
    public function __construct(string $message = 'Заголовок X-Idempotency-Key обязателен', int $code = 400)
    {
        parent::__construct($message, $code);
    }
}
