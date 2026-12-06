<?php

namespace App\UseCases\ServiceSubmission\QueryDetail;

readonly class QueryDetailServiceSubmissionInput
{
    public function __construct(
        public int $id
    ) {}
}
