<?php

namespace App\Exceptions;

class MediaLimitExceededException extends DomainException
{
    public function __construct(string $message = 'У услуги не может быть больше 10 изображений.', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
