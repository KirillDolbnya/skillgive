<?php

namespace App\UseCases\ServiceSubmission\DeleteMedia;

readonly class DeleteMediaServiceSubmissionInput
{
    public function __construct(
        public int $submissionId,
        public int $mediaId
    ) {}
}
