<?php

namespace App\UseCases\Chat\SendMessage;

use App\Events\MessageSendEvent;
use App\Exceptions\ChatNotFoundException;
use App\Exceptions\MessageNotFoundException;
use App\Exceptions\UserBlockedException;
use App\Jobs\SendChatMessageJob;
use App\Models\UserBlock;
use App\Repositories\ChatRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class SendMessage
{
    public function __construct(
        private readonly ChatRepository $chatRepository,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * @throws \Throwable
     */
    public function __invoke(SendMessageInput $input): SendMessageOutput
    {
        return DB::transaction(function () use ($input): SendMessageOutput {
            $authUser = auth('api')->user();

            $chat = $this->chatRepository->getChatById($input->chatId);

            if ($chat === null) {
                throw new ChatNotFoundException;
            }

            Gate::forUser($authUser)->authorize('sendMessage', $chat);

            $recipientId = $chat->client_id === $authUser->id ? $chat->provider_id : $chat->client_id;

            $blocks = $this->userRepository->isBlock($authUser->id, $recipientId);

            if (! $blocks->isEmpty()) {
                $isBlockedByMe = $blocks->contains(function (UserBlock $userBlock) use ($authUser, $recipientId): bool {
                    return $userBlock->blocker_id === $authUser->id && $userBlock->blocked_id === $recipientId;
                });

                $isBlockedByCompanion = $blocks->contains(function (UserBlock $userBlock) use ($authUser, $recipientId): bool {
                    return $userBlock->blocker_id === $recipientId && $userBlock->blocked_id === $authUser->id;
                });

                if ($isBlockedByMe || $isBlockedByCompanion) {
                    $message = $isBlockedByMe ? 'Невозможно отправить сообщение, вы заблокировали пользователя!' : 'Невозможно отправить сообщение, пользователь вас заблокировал!';

                    throw new UserBlockedException($message);
                }
            }

            $messageReplyTo = null;
            $messageReplyToId = null;
            if ($input->replyTo !== null) {
                $messageReplyTo = $this->chatRepository->getMessageByIdWithChatId($input->replyTo, $chat->id);

                if ($messageReplyTo === null) {
                    throw new MessageNotFoundException;
                }

                $messageReplyToId = $messageReplyTo->id;
            }

            $message = $this->chatRepository->sendMessage($authUser->id, $chat->id, $input->message, $messageReplyToId);

            $this->chatRepository->updateLastMessageAt($chat, $message->created_at->toDateTimeString());

            DB::afterCommit(static function () use ($message, $messageReplyTo, $chat, $recipientId, $authUser) {
                if ($message->wasRecentlyCreated) {
                    try {
                        MessageSendEvent::dispatch($message, $messageReplyTo);
                    } catch (\Throwable $exception) {
                        Log::error('Unexpected error during event broadcasting', ['exception' => $exception]);
                    }
                }

                if (Cache::add("chat:{$chat->id}:user_notify:{$recipientId}", true, now()->addMinutes())) {
                    SendChatMessageJob::dispatch($chat->id, $recipientId, $authUser->id)->delay(now()->addMinutes());
                }
            });

            return new SendMessageOutput(
                $message->chat_id,
                $message->id,
                $message->user_id,
                $message->message,
                $message->created_at->toIso8601String(),
                $message->read_at?->toIso8601String(),
                $message->reply_to_message_id
            );
        });
    }
}
