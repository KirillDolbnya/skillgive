<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSendEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Message $message,
        public ?Message $replyTo,
    ) {
        //
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('Chat.'.$this->message->chat_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.send';
    }

    /**
     * @return array{
     *     chat_id: int,
     *     message_id: int,
     *     message: string,
     *     reply_to: array{id: int, message: string, user_id: int}|null,
     *     user_id: int,
     *     read_at: string|null,
     *     created_at: string|null,
     * }
     */
    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->message->chat_id,
            'message_id' => $this->message->id,
            'message' => $this->message->message,
            'reply_to' => $this->replyTo !== null ? [
                'id' => $this->replyTo->id,
                'message' => $this->replyTo->message,
                'user_id' => $this->replyTo->user_id,
            ] : null,
            'user_id' => $this->message->user_id,
            'read_at' => $this->message->read_at?->toIso8601String(),
            'created_at' => $this->message->created_at->toIso8601String(),
        ];
    }
}
