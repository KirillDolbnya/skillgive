<?php

namespace App\UseCases\User;

readonly class QueryDetailUserOutput
{
    /**
     * @param array<int, array{
     *     id: int,
     *     title: string,
     *     description: string,
     *     price: int,
     *     category: array{
     *         id: int,
     *         name: string,
     *     },
     * }> $services
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $services
    ) {}
}
