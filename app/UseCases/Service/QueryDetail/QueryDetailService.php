<?php

namespace App\UseCases\Service\QueryDetail;

use App\Exceptions\ServiceNotFoundException;
use App\Models\Media;
use App\Repositories\ServiceRepository;
use Illuminate\Support\Facades\Storage;

class QueryDetailService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository,
    ) {}

    /**
     * @throws ServiceNotFoundException
     */
    public function __invoke(QueryDetailServiceInput $input): QueryDetailServiceOutput
    {
        $service = $this->serviceRepository->getById($input->id);

        if ($service === null) {
            throw new ServiceNotFoundException;
        }

        $user = [
            'id' => $service->user->id,
            'name' => $service->user->name ?? 'Пользователь #'.$service->user->id,
        ];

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

        return new QueryDetailServiceOutput(
            $service->id,
            $service->title,
            $service->description,
            $service->price,
            $user,
            $category,
            $images
        );
    }
}
