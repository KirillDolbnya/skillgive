<?php

namespace App\UseCases\Chat\Create;

use App\Events\ChatCreatedEvent;
use App\Repositories\ChatRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreateChat
{
    public function __construct(
        private readonly ChatRepository $chatRepository,
    ) {}

    public function __invoke(CreateChatInput $input): CreateChatOutput
    {
        $chat = $this->chatRepository->create($input->clientId, $input->providerId, $input->serviceId);

        if ($chat->wasRecentlyCreated) {
            DB::afterCommit(static function () use ($input, $chat) {
                try {
                    ChatCreatedEvent::dispatch($input->providerId, $chat);
                } catch (\Throwable $exception) {
                    Log::error('Unexpected error during event broadcasting', ['exception' => $exception]);
                }
            });
        }

        return new CreateChatOutput($chat->id, $chat->client_id, $chat->provider_id, $chat->service_id);
    }
}
