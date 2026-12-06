<?php

namespace App\UseCases\ServiceSubmission\Create;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\ServiceSubmissionType;
use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\MediaNotFoundException;
use App\Exceptions\ServiceLockedException;
use App\Exceptions\ServiceNotFoundException;
use App\Models\Media;
use App\Repositories\CategoryRepository;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\ServiceSubmissionRepository;
use App\Services\MediaLimitGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Random\RandomException;

class CreateServiceSubmission
{
    public function __construct(
        private readonly ServiceSubmissionRepository $serviceSubmissionRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly ServiceRepository $serviceRepository,
    ) {}

    /**
     * @throws RandomException
     * @throws \Throwable
     */
    public function __invoke(CreateServiceSubmissionInput $input): CreateServiceSubmissionOutput
    {
        return DB::transaction(function () use ($input): CreateServiceSubmissionOutput {
            $user = auth('api')->user();

            $service = null;
            $serviceImages = [];
            if ($input->serviceId !== null) {
                $service = $this->serviceRepository->getByIdForUpdate($input->serviceId);

                if ($service === null) {
                    throw new ServiceNotFoundException;
                }

                Gate::forUser($user)->authorize('update', $service);

                $serviceImages = $service->media->pluck('id')->toArray();

                if ($service->is_locked) {
                    throw new ServiceLockedException;
                }

                $service = $this->serviceRepository->lock($service);
            }

            $title = $input->title ?? $service?->title;
            $description = $input->description ?? $service?->description;
            $price = $input->price ?? $service?->price;
            $categoryId = $input->categoryId ?? $service?->category_id;
            $type = $service === null ? ServiceSubmissionType::Create : ServiceSubmissionType::Update;
            $status = ServiceSubmissionStatus::Pending;

            $category = $this->categoryRepository->getById($categoryId);

            if ($category === null) {
                throw new CategoryNotFoundException;
            }

            $serviceSubmission = $this->serviceSubmissionRepository->create($title, $description, $price, $status, $type, $category->id, $user->id, $service?->id);

            $images = null;
            if (! empty($input->images)) {
                $images = $this->mediaRepository->getByIdsForUpdate($input->images);
                $imageIds = $images->pluck('id')->toArray();

                if (count($imageIds) < count($input->images)) {
                    $notFound = array_diff($input->images, $imageIds);

                    throw new MediaNotFoundException('Изображения с данными ID не найдены '.implode(', ', $notFound));
                }

                foreach ($images as $image) {
                    Gate::forUser($user)->authorize('attach', [$image, $serviceSubmission, $service]);
                }

                $newImageIds = MediaLimitGuard::handle($imageIds, [], $serviceImages);

                $this->mediaRepository->attachToModel($newImageIds, $serviceSubmission);
            }

            $submissionTitle = $type === ServiceSubmissionType::Create ? 'Заявка на создание услуги #'.$serviceSubmission->id : 'Заявка на обновление услуги #'.$serviceSubmission->id;
            $serviceSubmission = $this->serviceSubmissionRepository->updateTitle($serviceSubmission, $submissionTitle);

            $serviceData = $service !== null ? [
                'id' => $service->id,
                'title' => $service->title,
            ] : null;

            $imagesData = $images?->map(fn (Media $image): array => [
                'id' => $image->id,
                'sort_order' => $image->sort_order,
                'url' => Storage::disk('public')->url($image->file_path),
            ])->values()->all();

            return new CreateServiceSubmissionOutput(
                $serviceSubmission->id,
                $serviceSubmission->submission_title,
                $serviceSubmission->service_title,
                $serviceSubmission->description,
                $serviceSubmission->price,
                $serviceSubmission->created_at->toISOString(),
                $serviceSubmission->status->value,
                ['id' => $category->id, 'name' => $category->name],
                $imagesData,
                $serviceData
            );
        });
    }
}
