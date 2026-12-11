<?php

namespace App\UseCases\User\Block;

readonly class BlockUserOutput
{
    public function __construct(
        public int $blockerId,
        public int $blockedId,
        public bool $isBlocked,
    ) {}
}
