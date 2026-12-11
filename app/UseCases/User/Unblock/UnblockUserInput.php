<?php

namespace App\UseCases\User\Unblock;

readonly class UnblockUserInput
{
    public function __construct(
        public int $blockedId
    ) {}
}
