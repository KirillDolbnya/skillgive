<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MessageSendRequest;
use App\Http\Requests\ReadMessageRequest;
use App\UseCases\Chat\QueryMyDetail\QueryMyDetailChat;
use App\UseCases\Chat\QueryMyDetail\QueryMyDetailChatInput;
use App\UseCases\Chat\ReadMessage\ReadMessage;
use App\UseCases\Chat\ReadMessage\ReadMessageInput;
use App\UseCases\Chat\SendMessage\SendMessage;
use App\UseCases\Chat\SendMessage\SendMessageInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function show(Request $request, QueryMyDetailChat $queryMyDetailChat): JsonResponse
    {
        $input = new QueryMyDetailChatInput((int) $request->route('chatId'));

        $output = ($queryMyDetailChat)($input);

        return response()->json([
            'id' => $output->chatId,
            'service' => $output->service,
            'companion' => $output->companion,
            'messages' => $output->messages,
            'is_blocked_by_me' => $output->isBlockedByMe,
            'is_blocked_by_companion' => $output->isBlockedByCompanion,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function sendMessage(MessageSendRequest $request, SendMessage $sendMessage): JsonResponse
    {
        $input = new SendMessageInput(
            (int) $request->route('chatId'),
            $request->string('message')->toString(),
            $request->filled('reply_to') ? $request->integer('reply_to') : null,
        );

        $output = ($sendMessage)($input);

        return response()->json([
            'id' => $output->chatId,
            'message_id' => $output->messageId,
            'message' => $output->message,
            'created_at' => $output->createdAt,
            'read_at' => $output->readAt,
            'reply_to' => $output->replyTo,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function markAsRead(ReadMessageRequest $request, ReadMessage $readMessage): JsonResponse
    {
        $input = new ReadMessageInput((int) $request->route('chatId'), $request->array('message_ids'));

        $output = ($readMessage)($input);

        return response()->json([
            'chat_id' => $output->chatId,
            'message_ids' => $output->messageIds,
            'read_at' => $output->readAt,
        ]);
    }
}
