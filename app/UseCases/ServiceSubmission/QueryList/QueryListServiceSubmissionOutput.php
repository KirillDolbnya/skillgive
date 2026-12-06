<?php

namespace App\UseCases\ServiceSubmission\QueryList;

readonly class QueryListServiceSubmissionOutput
{
    /**
     * @param  array<int, array{
     *     id: int,
     *     submission_title: string,
     *     service_title: string,
     *     description: string,
     *     price: int,
     *     created_at: string,
     *     status: string,
     *     rejection_reason: ?string,
     * }>  $items
     */
    public function __construct(
        public array $items,
    ) {}
}
