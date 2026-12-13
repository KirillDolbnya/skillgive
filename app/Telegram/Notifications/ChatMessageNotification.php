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
        $word = $this->pluralize($messageCount, ['непрочитанное сообщение', 'непрочитанных сообщения', 'непрочитанных сообщений']);

        $message = "💬 У вас {$messageCount} {$word}  от {$senderName}";
        $path = '?chat_id='.$chatId;

        $this->bot->sendMessage(
            text: $message,
            chat_id: $telegramId,
            reply_markup: $this->openAppKeyboard->make('Открыть чат', $path)
        );
    }

    /**
     * @param  array{string, string, string}  $titles
     */
    private function pluralize(int $number, array $titles): string
    {
        $cases = [2, 0, 1, 1, 1, 2];

        return $titles[($number % 100 > 4 && $number % 100 < 20) ? 2 : $cases[min($number % 10, 5)]];
    }
}
