<?php

namespace App\UseCases\Chat\ReadMessage;

use App\Events\MessageReadEvent;
use App\Exceptions\ChatNotFoundException;
use App\Repositories\ChatRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class ReadMessage
{
    public function __construct(
        private readonly ChatRepository $chatRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(ReadMessageInput $input): ReadMessageOutput
    {
        return DB::transaction(function () use ($input) {
            $authUser = auth('api')->user();

            $chat = $this->chatRepository->getChatById($input->chatId);

            if ($chat === null) {
                throw new ChatNotFoundException;
            }

            Gate::forUser($authUser)->authorize('sendMessage', $chat);

            $messages = $this->chatRepository->getMessageByIds($input->messageIds, $chat->id, $authUser->id);
            $messageIds = $messages->pluck('id')->toArray();

            $now = now();
            $this->chatRepository->maskAsReadMessages($messageIds, $chat->id, $now);

            DB::afterCommit(static function () use ($authUser, $chat, $messageIds, $now) {
                try {
                    MessageReadEvent::dispatch($authUser->id, $chat->id, $messageIds, $now->toIso8601String());
                } catch (\Throwable $exception) {
                    Log::error('Unexpected error during event broadcasting', ['exception' => $exception]);
                }
            });

            return new ReadMessageOutput(
                $chat->id,
                $messageIds,
                $now->toIso8601String(),
            );
        });
    }
}
