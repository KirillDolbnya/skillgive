<?php

namespace App\UseCases\Service\QueryMyDetail;

use App\Exceptions\ServiceNotFoundException;
use App\Models\Media;
use App\Repositories\ServiceRepository;
use Illuminate\Support\Facades\Storage;

class QueryMyDetailService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository
    ) {}

    /**
     * @throws ServiceNotFoundException
     */
    public function __invoke(QueryMyDetailServiceInput $input): QueryMyDetailServiceOutput
    {
        $user = auth('api')->user();

        $service = $this->serviceRepository->getByIdWithUserId($input->serviceId, $user->id);

        if ($service === null) {
            throw new ServiceNotFoundException;
        }

        $category = [
            'id' => $service->category->id,
            'name' => $service->category->name,
        ];

        $images = $service->media->map(function (Media $image): array {
            return [
                'id' => $image->id,
                'sort_order' => $image->sort_order,
                'url' => Storage::disk('public')->url($image->file_path),
            ];
        })->sortBy('sort_order')->values()->all();

        return new QueryMyDetailServiceOutput(
            $service->id,
            $service->title,
            $service->description,
            $service->price,
            $service->is_locked,
            $category,
            $images,
        );
    }
}
