<?php

namespace App\Events;

use App\Models\Chat;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatCreatedEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public int $userId,
        public Chat $chat,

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
            new PrivateChannel('User.'.$this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat.created';
    }

    /**
     * @return array{
     *     id: int,
     *     companion: array{id: int, name: string},
     *     service: array{id: int, title: string},
     *     unread_count: int,
     *     last_message: null,
     * }
     */
    public function broadcastWith(): array
    {
        $service = $this->chat->service;
        $companion = $this->chat->client;

        return [
            'id' => $this->chat->id,
            'companion' => [
                'id' => $companion->id,
                'name' => $companion->name,
            ],
            'service' => [
                'id' => $service->id,
                'title' => $service->title,
            ],
            'unread_count' => 0,
            'last_message' => null,
        ];
    }
}
