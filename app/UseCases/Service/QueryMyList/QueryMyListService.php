<?php

namespace App\UseCases\Service\QueryMyList;

use App\Models\Service;
use App\Repositories\ServiceRepository;

class QueryMyListService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository
    ) {}

    public function __invoke(): QueryMyListServiceOutput
    {
        $user = auth('api')->user();

        $services = $this->serviceRepository->getAllByUserId($user->id);

        $serviceData = $services->map(function (Service $service): array {
            return [
                'id' => $service->id,
                'title' => $service->title,
                'description' => $service->description,
                'price' => $service->price,
                'is_locked' => $service->is_locked,
                'category' => [
                    'id' => $service->category->id,
                    'name' => $service->category->name,
                ],
            ];
        })->values()->all();

        return new QueryMyListServiceOutput($serviceData);
    }
}
