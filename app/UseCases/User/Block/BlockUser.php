<?php

namespace App\UseCases\User\Block;

use App\Events\UserBlockEvent;
use App\Exceptions\CannotBlockSelfException;
use App\Exceptions\UserNotFoundException;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BlockUser
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(BlockUserInput $input): BlockUserOutput
    {
        return DB::transaction(function () use ($input): BlockUserOutput {
            $authUser = auth('api')->user();

            $blockedUser = $this->userRepository->getById($input->blockedId);

            if ($blockedUser === null) {
                throw new UserNotFoundException;
            }

            if ($blockedUser->id === $authUser->id) {
                throw new CannotBlockSelfException;
            }

            $block = $this->userRepository->blockUser($authUser->id, $blockedUser->id);

            if ($block->wasRecentlyCreated) {
                DB::afterCommit(static function () use ($block): void {
                    try {
                        UserBlockEvent::dispatch($block->blocker_id, $block->blocked_id);
                    } catch (\Throwable $exception) {
                        Log::error('Unexpected error during event broadcasting', ['exception' => $exception]);
                    }
                });
            }

            return new BlockUserOutput(
                $block->blocker_id,
                $block->blocked_id,
                true
            );
        });
    }
}
