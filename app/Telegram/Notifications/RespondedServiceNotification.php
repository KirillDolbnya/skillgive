<?php

namespace App\Telegram\Notifications;

use App\Telegram\Keyboards\OpenAppKeyboard;
use SergiX44\Nutgram\Nutgram;

class RespondedServiceNotification
{
    public function __construct(
        private readonly Nutgram $bot,
        private readonly OpenAppKeyboard $openAppKeyboard,
    ) {}

    public function handle(int $chatId, string $serviceTitle, int $userTelegramId): void
    {
        $message = '🔔 Новый отклик на вашу услугу '.$serviceTitle;
        $path = '?chat_id='.$chatId;

        $this->bot->sendMessage(
            text: $message,
            chat_id: $userTelegramId,
            reply_markup: $this->openAppKeyboard->make('Открыть чат', $path)
        );
    }
}
