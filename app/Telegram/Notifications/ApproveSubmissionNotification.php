<?php

namespace App\Telegram\Notifications;

use App\Telegram\Keyboards\OpenAppKeyboard;
use SergiX44\Nutgram\Nutgram;

class ApproveSubmissionNotification
{
    public function __construct(
        private readonly Nutgram $bot,
        private readonly OpenAppKeyboard $openAppKeyboard,
    ) {}

    public function handle(string $title, int $chatId, int $serviceId): void
    {
        $message = "✅ Ваша заявка «{$title}» одобрена!";
        $path = '?services_id='.$serviceId;

        $this->bot->sendMessage(
            text: $message,
            chat_id: $chatId,
            reply_markup: $this->openAppKeyboard->make('Перейти к услуге', $path)
        );
    }
}
