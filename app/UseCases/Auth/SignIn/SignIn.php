<?php

namespace App\UseCases\Auth\SignIn;

use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;

class SignIn
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(SignInInput $input): SignInOutput
    {
        return DB::transaction(function () use ($input): SignInOutput {
            $data = array_filter([
                'telegram_id' => $input->telegramId,
                'name' => $input->name,
            ], fn (mixed $value): bool => $value !== null);

            $user = $this->userRepository->firstOrCreate($data);

            if ($user->wasRecentlyCreated && $user->name === null) {
                $name = 'Пользователь #'.$user->id;
                $user = $this->userRepository->updateName($user, $name);
            }

            $token = $user->createToken('webApp')->plainTextToken;

            return new SignInOutput(
                $user->id,
                $user->telegram_id,
                $user->name,
                $token
            );
        });
    }
}
