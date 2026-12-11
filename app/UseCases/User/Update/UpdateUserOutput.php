<?php

namespace App\UseCases\User\Update;

readonly class UpdateUserOutput
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
    ) {}
}
