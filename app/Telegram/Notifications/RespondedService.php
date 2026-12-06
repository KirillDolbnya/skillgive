<?php

namespace App\Telegram\Notifications;

use SergiX44\Nutgram\Nutgram;

class RespondedService
{
    public function __construct(
        private readonly Nutgram $bot,
    ) {}

    public function handle(string $serviceTitle, int $chatId): void
    {
        $message = '🔔 Новый отклик на вашу услугу '.$serviceTitle;

        $this->bot->sendMessage(
            text: $message,
            chat_id: $chatId,
        );
    }
}
