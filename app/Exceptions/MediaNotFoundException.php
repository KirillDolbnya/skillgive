<?php

namespace App\Exceptions;

class MediaNotFoundException extends DomainException
{
    public function __construct(string $message = 'Файл не найден', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
