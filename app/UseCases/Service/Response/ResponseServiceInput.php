<?php

namespace App\UseCases\Service\Response;

readonly class ResponseServiceInput
{
    public function __construct(
        public int $serviceId,
    ) {}
}
