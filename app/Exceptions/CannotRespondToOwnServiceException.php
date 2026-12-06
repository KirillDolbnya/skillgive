<?php

namespace App\Exceptions;

class CannotRespondToOwnServiceException extends DomainException
{
    public function __construct(string $message = 'Нельзя откликнуться на свою же услугу', int $code = 403)
    {
        parent::__construct($message, $code);
    }
}
