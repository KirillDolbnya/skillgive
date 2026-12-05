<?php

namespace App\Exceptions;

class CategoryNotFoundException extends DomainException
{
    public function __construct(string $message = 'Категория не найдена', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
