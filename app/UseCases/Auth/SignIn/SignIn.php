<?php

namespace App\UseCases\Auth\SignIn;

use App\Repositories\UserRepository;

class SignIn
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function __invoke(SignInInput $input): SignInOutput
    {
        $data = array_filter([
            'telegram_id' => $input->telegramId,
            'name' => $input->name,
        ], fn (mixed $value): bool => $value !== null);

        $user = $this->userRepository->firstOrCreate($data);

        $token = $user->createToken('webApp')->plainTextToken;

        return new SignInOutput(
            $user->id,
            $user->telegram_id,
            $user->name,
            $token
        );
    }
}
