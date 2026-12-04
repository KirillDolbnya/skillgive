<?php

namespace App\Exceptions;

use Exception;

class MediaLimitExceededException extends Exception
{
    public function __construct(string $message = 'У услуги не может быть больше 10 изображений.', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
