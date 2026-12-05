<?php

namespace App\Exceptions;

class ServiceSubmissionCannotBeUpdatedException extends DomainException
{
    public function __construct(string $message = 'Нельзя редактировать заявку, которая уже прошла модерацию.', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
