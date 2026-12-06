<?php

namespace App\UseCases\User;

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
        $user = $this->userRepository->getByIdWithServices($input->id);

        if ($user === null) {
            throw new UserNotFoundException;
        }

        $services = $user->services->map(function (Service $service): array {
            return [
                'id' => $service->id,
                'title' => $service->title,
                'description' => $service->description,
                'price' => $service->price,
                'category' => [
                    'id' => $service->category->id,
                    'name' => $service->category->name,
                ],
            ];
        })->values()->all();

        return new QueryDetailUserOutput(
            $user->id,
            $user->name ?? 'Пользователь #'.$user->id,
            $services,
        );
    }
}
