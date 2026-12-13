<?php

namespace App\Telegram\Commands;

use App\Enums\BotSettingKeyEnum;
use App\Enums\CacheKeyEnum;
use App\Repositories\BotSettingRepository;
use App\Telegram\Keyboards\OpenAppKeyboard;
use App\Telegram\Keyboards\SetChatMenuButton;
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
        private readonly BotSettingRepository $botSettingRepository,
        private readonly SetChatMenuButton $setChatMenuButton,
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

        if ($botSettings->file !== null && Storage::disk('public')->exists($botSettings->file)) {
            $this->sendWelcomeFile($bot, $botSettings->file, $message);

            return;
        }

        $bot->sendMessage(
            text: $message,
            parse_mode: 'HTML',
            reply_markup: $this->openAppKeyboard->make()
        );

        $bot->setChatMenuButton(menu_button: $this->setChatMenuButton->make());
    }

    private function sendWelcomeFile(Nutgram $bot, string $filePath, string $caption): void
    {
        $fileId = $this->botSettingRepository->getCache(CacheKeyEnum::FIleId);
        $file = $fileId ?? InputFile::make(Storage::disk('public')->path($filePath));
        $mimeType = Storage::disk('public')->mimeType($filePath);

        $result = null;

        if (is_string($mimeType) && str_starts_with($mimeType, 'video/')) {
            $result = $bot->sendVideo(
                video: $file,
                caption: $caption,
                parse_mode: 'HTML',
                reply_markup: $this->openAppKeyboard->make()
            );
        } elseif (is_string($mimeType) && str_starts_with($mimeType, 'image/')) {
            $result = $bot->sendPhoto(
                photo: $file,
                caption: $caption,
                parse_mode: 'HTML',
                reply_markup: $this->openAppKeyboard->make()
            );
        }

        if ($fileId === null && $result !== null) {
            $newFileId = null;

            if (! empty($result->photo)) {
                $largestPhoto = end($result->photo);
                $newFileId = $largestPhoto->file_id;
            } elseif ($result->video !== null) {
                $newFileId = $result->video->file_id;
            }

            if ($newFileId !== null) {
                $this->botSettingRepository->setCache(CacheKeyEnum::FIleId, $newFileId);
            }
        }

        $bot->setChatMenuButton(menu_button: $this->setChatMenuButton->make());
    }

    private function formatHtml(string $text): string
    {
        $cleanText = str_replace(['</p>', '<br>', '<br/>', '<br />'], ["\n\n", "\n", "\n", "\n"], $text);

        return trim(strip_tags($cleanText, '<b><strong><i><em><u><ins><s><strike><del><a><code><pre>'));
    }
}
