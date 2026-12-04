<?php

namespace App\UseCases\Service\Create;

use App\Exceptions\CategoryNotFoundException;
use App\Models\Media;
use App\Repositories\CategoryRepository;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly CategoryRepository $categoryRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(CreateServiceInput $input): CreateServiceOutput
    {
        return DB::transaction(function () use ($input): CreateServiceOutput {
            $category = $this->categoryRepository->getById($input->category_id);

            if ($category === null) {
                throw new CategoryNotFoundException;
            }

            $service = $this->serviceRepository->create($input->title, $input->description, $input->price, $category->id, $input->user_id);

            $images = null;
            if (! empty($input->images)) {
                $images = $this->mediaRepository->getByIds($input->images, $input->user_id);
                $imageIds = $images->pluck('id')->toArray();
                $this->mediaRepository->attachToModel($imageIds, $service);
            }

            $imagesData = $images?->map(fn (Media $image): array => [
                'id' => $image->id,
                'sort_order' => $image->sort_order,
                'url' => Storage::disk('public')->url($image->file_path),
            ])->values()->all();

            return new CreateServiceOutput(
                $service->id,
                $service->title,
                $service->description,
                $service->price,
                ['id' => $category->id, 'name' => $category->name],
                $imagesData
            );
        });
    }
}
