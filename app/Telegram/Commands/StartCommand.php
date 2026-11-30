<?php

namespace App\Telegram\Commands;

use App\Enums\BotSettingKeyEnum;
use App\Enums\CacheKeyEnum;
use App\Repositories\BotSettingRepository;
use App\Telegram\Keyboards\OpenAppKeyboard;
use Illuminate\Support\Facades\Storage;
use SergiX44\Nutgram\Handlers\Type\Command;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Types\Internal\InputFile;

class StartCommand extends Command
{
    protected string $command = 'start';

    protected ?string $description = 'Запуск бота';

    public function __construct(
        private readonly OpenAppKeyboard $openAppKeyboard,
        private readonly BotSettingRepository $botSettingRepository
    ) {
        parent::__construct();
    }

    public function handle(Nutgram $bot): void
    {
        $botSettings = $this->botSettingRepository->getValue(BotSettingKeyEnum::StartKey);

        $message = 'Добро пожаловать!';
        if ($botSettings->text !== null) {
            $message = $this->formatHtml($botSettings->text);
        }

        if ($botSettings->photo !== null && Storage::disk('public')->exists($botSettings->photo)) {
            $this->sendWelcomePhoto($bot, $botSettings->photo, $message);

            return;
        }

        $bot->sendMessage(
            text: $message,
            parse_mode: 'HTML',
            reply_markup: $this->openAppKeyboard->make()
        );
    }

    private function sendWelcomePhoto(Nutgram $bot, string $photoPath, string $caption): void
    {
        $photoId = $this->botSettingRepository->getCache(CacheKeyEnum::PhotoId);
        $photo = $photoId ?? InputFile::make(Storage::disk('public')->path($photoPath));

        $result = $bot->sendPhoto(
            photo: $photo,
            caption: $caption,
            parse_mode: 'HTML',
            reply_markup: $this->openAppKeyboard->make()
        );

        if ($photoId === null && ! empty($result->photo)) {
            $largestPhoto = end($result->photo);
            $this->botSettingRepository->setCache(CacheKeyEnum::PhotoId, $largestPhoto->file_id);
        }
    }

    private function formatHtml(string $text): string
    {
        $cleanText = str_replace(['</p>', '<br>', '<br/>', '<br />'], ["\n\n", "\n", "\n", "\n"], $text);

        return trim(strip_tags($cleanText, '<b><strong><i><em><u><ins><s><strike><del><a><code><pre>'));
    }
}
