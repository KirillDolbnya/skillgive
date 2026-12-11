<?php

namespace App\Telegram\Notifications;

use App\Telegram\Keyboards\OpenAppKeyboard;
use SergiX44\Nutgram\Nutgram;

class ChatMessageNotification
{
    public function __construct(
        private readonly Nutgram $bot,
        private readonly OpenAppKeyboard $openAppKeyboard,
    ) {}

    public function handle(int $chatId, int $telegramId, int $messageCount, string $senderName): void
    {
        $message = '💬 У вас '.$messageCount.'непрочитанных сообщений от '.$senderName;
        $path = '?chat_id='.$chatId;

        $this->bot->sendMessage(
            text: $message,
            chat_id: $telegramId,
            reply_markup: $this->openAppKeyboard->make('Открыть чат', $path)
        );
    }
}
