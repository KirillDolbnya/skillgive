<?php

namespace App\Exceptions;

use Exception;

class MediaNotFoundException extends Exception
{
    public function __construct(string $message = 'Файл не найден', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
