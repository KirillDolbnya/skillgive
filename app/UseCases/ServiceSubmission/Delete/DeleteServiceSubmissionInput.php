<?php

namespace App\UseCases\ServiceSubmission\Delete;

readonly class DeleteServiceSubmissionInput
{
    public function __construct(
        public int $id
    ) {}
}
