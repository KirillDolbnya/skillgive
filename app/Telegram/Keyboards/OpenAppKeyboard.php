<?php

namespace App\Telegram\Keyboards;

use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\WebApp\WebAppInfo;

final readonly class OpenAppKeyboard
{
    public function __construct(
        private string $url
    ) {}

    public function make(string $buttonText = 'Начать', ?string $path = null): InlineKeyboardMarkup
    {
        $baseUrl = rtrim($this->url, '/');
        $url = $path !== null ? $baseUrl.'/'.ltrim($path, '/') : $baseUrl;

        return InlineKeyboardMarkup::make()
            ->addRow(
                InlineKeyboardButton::make(
                    text: $buttonText,
                    web_app: new WebAppInfo($url),
                )
            );
    }
}
