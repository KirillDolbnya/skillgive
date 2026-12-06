<?php

namespace App\UseCases\ServiceSubmission\Update;

use App\Enums\ServiceSubmissionStatus;
use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\MediaNotFoundException;
use App\Exceptions\ServiceNotFoundException;
use App\Exceptions\ServiceSubmissionCannotBeUpdatedException;
use App\Exceptions\ServiceSubmissionNotFoundException;
use App\Models\Media;
use App\Repositories\CategoryRepository;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\ServiceSubmissionRepository;
use App\Services\MediaLimitGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class UpdateServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
        private readonly ServiceRepository $serviceRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly CategoryRepository $categoryRepository,
    ) {}

    /**
     * @throws ServiceSubmissionNotFoundException
     * @throws \Throwable
     */
    public function __invoke(UpdateServiceSubmissionInput $input): UpdateServiceSubmissionOutput
    {
        return DB::transaction(function () use ($input) {
            $user = auth('api')->user();

            $submission = $this->serviceSubmissionRepository->getByIdForUpdate($input->id);

            if ($submission === null) {
                throw new ServiceSubmissionNotFoundException;
            }

            $service = null;
            $serviceImages = [];
            if ($submission->service_id !== null) {
                $service = $this->serviceRepository->getByIdForUpdate($submission->service_id);

                if ($service === null) {
                    throw new ServiceNotFoundException;
                }

                Gate::forUser($user)->authorize('update', $service);

                $serviceImages = $service->media->pluck('id')->toArray();
            }

            Gate::forUser($user)->authorize('update', $submission);

            if ($submission->status !== ServiceSubmissionStatus::Pending) {
                throw new ServiceSubmissionCannotBeUpdatedException;
            }

            $category = null;
            $categoryId = null;
            if ($input->categoryId !== null) {
                $category = $this->categoryRepository->getById($input->categoryId);

                if ($category === null) {
                    throw new CategoryNotFoundException;
                }

                $categoryId = $category->id;
            }

            $data = array_filter([
                'service_title' => $input->title,
                'description' => $input->description,
                'price' => $input->price,
                'category_id' => $categoryId,
                'version' => $submission->version + 1,
            ], fn ($value) => $value !== null);

            $submission = $this->serviceSubmissionRepository->update($submission, $data);

            $images = null;
            if (! empty($input->images)) {
                $submissionImages = $submission->media->pluck('id')->toArray();
                $images = $this->mediaRepository->getByIdsForUpdate($input->images);
                $imageIds = $images->pluck('id')->toArray();

                foreach ($images as $image) {
                    Gate::forUser($user)->authorize('attach', [$image, $submission, $service]);
                }

                if (count($imageIds) < count($input->images)) {
                    $notFound = array_diff($input->images, $imageIds);

                    throw new MediaNotFoundException('Изображения с данными ID не найдены '.implode(', ', $notFound));
                }

                $newImageIds = MediaLimitGuard::handle($imageIds, $submissionImages, $serviceImages);

                $this->mediaRepository->attachToModel($newImageIds, $submission);
            }

            $service = $service ?? $submission->service;

            $serviceData = $service !== null ? [
                'id' => $service->id,
                'title' => $service->title,
            ] : null;

            $category = $category ?? $submission->category;

            $imagesData = $images?->map(fn (Media $image): array => [
                'id' => $image->id,
                'sort_order' => $image->sort_order,
                'url' => Storage::disk('public')->url($image->file_path),
            ])->values()->all();

            return new UpdateServiceSubmissionOutput(
                $submission->id,
                $submission->submission_title,
                $submission->service_title,
                $submission->description,
                $submission->price,
                $submission->created_at->toISOString(),
                $submission->status->value,
                $serviceData,
                ['id' => $category->id, 'name' => $category->name],
                $imagesData,
            );
        });
    }
}
