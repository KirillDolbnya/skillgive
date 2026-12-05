<?php

namespace App\UseCases\Service\Delete;

readonly class DeleteServiceInput
{
    public function __construct(
        public int $id
    ) {}
}
