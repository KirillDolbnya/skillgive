<?php

namespace App\Exceptions;

class ServiceSubmissionCannotBeDeletedException extends DomainException
{
    public function __construct(string $message = 'Нельзя удалить одобренную или отклоненную заявку', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
