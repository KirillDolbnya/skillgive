<?php

namespace App\Telegram\Keyboards;

use SergiX44\Nutgram\Telegram\Types\Command\MenuButtonWebApp;
use SergiX44\Nutgram\Telegram\Types\WebApp\WebAppInfo;

final readonly class SetChatMenuButton
{
    public function __construct(
        private string $url
    ) {}

    public function make(string $title = 'Открыть', ?string $path = null): MenuButtonWebApp
    {
        $url = $path !== null ? $this->url.'/'.ltrim($path, '/') : $this->url;

        return new MenuButtonWebApp(
            text: $title,
            web_app: new WebAppInfo(url: $url),
        );
    }
}
