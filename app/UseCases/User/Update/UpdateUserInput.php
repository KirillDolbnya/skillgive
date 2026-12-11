<?php

namespace App\UseCases\User\Update;

readonly class UpdateUserInput
{
    public function __construct(
        public ?string $name,
        public ?string $description,
        public bool $isDescription
    ) {}
}
