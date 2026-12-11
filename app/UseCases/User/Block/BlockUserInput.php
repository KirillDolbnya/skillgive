<?php

namespace App\UseCases\User\Block;

readonly class BlockUserInput
{
    public function __construct(
        public int $blockedId
    ) {}
}
