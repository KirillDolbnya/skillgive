<?php

namespace App\UseCases\User\Update;

use App\Repositories\UserRepository;

class UpdateUser
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function __invoke(UpdateUserInput $input): UpdateUserOutput
    {
        $user = auth('api')->user();

        $data = [];

        if ($input->name !== null) {
            $data['name'] = $input->name;
        }

        if ($input->isDescription) {
            $data['description'] = $input->description;
        }

        if (! empty($data)) {
            $user = $this->userRepository->update($user, $data);
        }

        return new UpdateUserOutput($user->id, $user->name, $user->description);
    }
}
