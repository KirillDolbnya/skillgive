<?php

namespace App\UseCases\ServiceSubmission\QueryList;

use App\Repositories\ServiceSubmissionRepository;

class QueryListServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
    ) {}

    public function __invoke(): QueryListServiceSubmissionOutput
    {
        $user = auth('api')->user();

        $submissions = $this->serviceSubmissionRepository->getAll($user->id);

        $submissionData = $submissions->map(fn ($submission) => [
            'id' => $submission->id,
            'submission_title' => $submission->submission_title,
            'service_title' => $submission->service_title,
            'description' => $submission->description,
            'price' => $submission->price,
            'created_at' => $submission->created_at->toISOString(),
            'status' => $submission->status->value,
            'rejection_reason' => $submission->rejection_reason,
        ])->values()->all();

        return new QueryListServiceSubmissionOutput($submissionData);
    }
}
