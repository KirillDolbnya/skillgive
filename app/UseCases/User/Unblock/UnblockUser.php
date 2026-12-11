<?php

namespace App\UseCases\User\Unblock;

use App\Events\UserUnblockEvent;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UnblockUser
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(UnblockUserInput $input): void
    {
        DB::transaction(function () use ($input): void {
            $authUser = auth('api')->user();

            $wasUnblocked = $this->userRepository->unblockUser($authUser->id, $input->blockedId);

            if ($wasUnblocked) {
                DB::afterCommit(static function () use ($authUser, $input): void {
                    try {
                        UserUnblockEvent::dispatch($authUser->id, $input->blockedId);
                    } catch (\Throwable $exception) {
                        Log::error('Unexpected error during event broadcasting', ['exception' => $exception]);
                    }
                });
            }
        });
    }
}
