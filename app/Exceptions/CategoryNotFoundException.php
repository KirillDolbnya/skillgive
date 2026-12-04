<?php

namespace App\Exceptions;

use Exception;

class CategoryNotFoundException extends Exception
{
    public function __construct(string $message = 'Категория не найдена', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
