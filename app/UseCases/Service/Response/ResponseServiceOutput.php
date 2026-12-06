<?php

namespace App\UseCases\Service\Response;

readonly class ResponseServiceOutput
{
    public function __construct(
        public int $id,
        public int $serviceId
    ) {}
}
