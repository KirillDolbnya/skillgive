<?php

namespace App\Telegram\Notifications;

use App\Telegram\Keyboards\OpenAppKeyboard;
use SergiX44\Nutgram\Nutgram;

class DeniedSubmissionNotification
{
    public function __construct(
        private readonly Nutgram $bot,
        private readonly OpenAppKeyboard $openAppKeyboard,
    ) {}

    public function handle(string $title, int $chatId, int $submissionId): void
    {
        $message = "❌ Ваша заявка {$title} отклонена!";
        $path = '?submission_id='.$submissionId;

        $this->bot->sendMessage(
            text: $message,
            chat_id: $chatId,
            reply_markup: $this->openAppKeyboard->make('Перейти к заявке', $path)
        );
    }
}
