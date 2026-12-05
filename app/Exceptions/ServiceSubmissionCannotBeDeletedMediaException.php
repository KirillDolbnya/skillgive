<?php

namespace App\Exceptions;

class ServiceSubmissionCannotBeDeletedMediaException extends DomainException
{
    public function __construct(string $message = 'Нельзя удалить изображение у подтвержденной или отклоненной заявки.', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
