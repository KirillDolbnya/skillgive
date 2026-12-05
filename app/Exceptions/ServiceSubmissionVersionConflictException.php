<?php

namespace App\Exceptions;

class ServiceSubmissionVersionConflictException extends DomainException
{
    public function __construct(string $message = 'Заявка была изменена автором. Обновите страницу, чтобы увидеть актуальную версию.', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
