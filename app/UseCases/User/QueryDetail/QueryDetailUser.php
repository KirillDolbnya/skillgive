<?php

namespace App\UseCases\User\QueryDetail;

use App\Exceptions\UserNotFoundException;
use App\Models\Service;
use App\Repositories\UserRepository;

class QueryDetailUser
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws UserNotFoundException
     */
    public function __invoke(QueryDetailUserInput $input): QueryDetailUserOutput
    {
        $authUser = auth()->user();

        $user = $this->userRepository->getByIdWithServices($input->id, $authUser->id);

        if ($user === null) {
            throw new UserNotFoundException;
        }

        $services = $user->services->map(function (Service $service): array {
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
                'is_responded' => $response !== null,
                'response_id' => $response?->id,
            ];
        })->values()->all();

        return new QueryDetailUserOutput(
            $user->id,
            $user->name,
            $user->description,
            $services,
        );
    }
}
