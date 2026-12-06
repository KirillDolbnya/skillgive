<?php

namespace App\UseCases\Service\QueryList;

use App\Models\Service;
use App\Repositories\ServiceRepository;

class QueryListService
{
    public function __construct(
        private readonly ServiceRepository $serviceRepository,
    ) {}

    public function __invoke(QueryListServiceInput $input): QueryListServiceOutput
    {
        $user = auth('api')->user();

        $paginator = $this->serviceRepository->getAll($user->id, $input->categoryId, $input->minPrice, $input->maxPrice, $input->search);

        $services = $paginator->getCollection()->map(function (Service $service): array {
            $response = $service->serviceResponses->first();

            return [
                'id' => $service->id,
                'title' => $service->title,
                'description' => $service->description,
                'price' => $service->price,
                'category' => [
                    'id' => $service->category->id,
                    'name' => $service->category->name,
                ],
                'user' => [
                    'id' => $service->user->id,
                    'name' => $service->user->name ?? 'Пользователь #'.$service->user->id,
                ],
                'is_responded' => $response !== null,
                'response_id' => $response?->id,
            ];
        })->values()->all();

        $perPage = $paginator->perPage();
        $currentPage = $paginator->currentPage();
        $hasMorePages = $paginator->hasMorePages();
        $total = $paginator->total();
        $lastPage = $paginator->lastPage();

        return new QueryListServiceOutput(
            $services,
            $currentPage,
            $lastPage,
            $perPage,
            $total,
            $hasMorePages,
        );
    }
}
