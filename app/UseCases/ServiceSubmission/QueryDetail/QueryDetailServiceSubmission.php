<?php

namespace App\UseCases\ServiceSubmission\QueryDetail;

use App\Exceptions\ServiceSubmissionNotFoundException;
use App\Models\Media;
use App\Repositories\ServiceSubmissionRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class QueryDetailServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
    ) {}

    /**
     * @throws ServiceSubmissionNotFoundException
     */
    public function __invoke(QueryDetailServiceSubmissionInput $input): QueryDetailServiceSubmissionOutput
    {
        $user = auth('api')->user();

        $submission = $this->serviceSubmissionRepository->getById($input->id);

        if ($submission === null) {
            throw new ServiceSubmissionNotFoundException;
        }

        Gate::forUser($user)->authorize('view', $submission);

        $category = $submission->category;
        $service = $submission->service;
        $images = $submission->media;

        $categoryData = [
            'id' => $category->id,
            'name' => $category->name,
        ];

        $serviceData = $service !== null ? [
            'id' => $service->id,
            'title' => $service->title,
            'description' => $service->description,
            'price' => $service->price,
        ] : null;

        $imagesData = $images->map(fn (Media $image): array => [
            'id' => $image->id,
            'sort_order' => $image->sort_order,
            'url' => Storage::disk('public')->url($image->file_path),
        ])->sortBy('sort_order')->values()->all();

        return new QueryDetailServiceSubmissionOutput(
            $submission->id,
            $submission->submission_title,
            $submission->service_title,
            $submission->description,
            $submission->price,
            $submission->created_at->toISOString(),
            $submission->status->value,
            $submission->rejection_reason,
            $serviceData,
            $categoryData,
            $imagesData,
        );
    }
}
