<?php

namespace App\UseCases\Auth\SignIn;

readonly class SignInInput
{
    public function __construct(
        public ?string $name,
        public int $telegramId
    ) {}
}
