<?php

namespace App\Filament\Pages;

use App\Dto\BotSettings\StartMessageDto;
use App\Enums\AdminRole;
use App\Enums\BotSettingKeyEnum;
use App\Repositories\BotSettingRepository;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;

/**
 * @property Schema $form
 */
class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Настройки бота';

    protected static ?string $title = 'Настройки бота';

    protected string $view = 'filament.pages.settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(BotSettingRepository $botSettingRepository): void
    {
        $start = $botSettingRepository->getValue(BotSettingKeyEnum::StartKey);

        $this->form->fill([
            'start_text' => $start->text,
            'start_file_path' => $start->file,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Приветственное сообщение')
                    ->schema([
                        FileUpload::make('start_file_path')
                            ->label('Приветственное изображение или видео')
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                                'video/mp4',
                            ])
                            ->disk('public')
                            ->directory('bot')
                            ->rules([
                                static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (! $value instanceof UploadedFile) {
                                        return;
                                    }

                                    $mime = (string) $value->getMimeType();
                                    $sizeInKb = $value->getSize() / 1024;

                                    if (str_starts_with($mime, 'image/') && $sizeInKb > 10240) {
                                        $fail('Размер изображения не должен превышать 10 МБ.');
                                    }

                                    if (str_starts_with($mime, 'video/') && $sizeInKb > 51200) {
                                        $fail('Размер видео не должен превышать 50 МБ.');
                                    }
                                },
                            ])
                            ->previewable(),

                        RichEditor::make('start_text')
                            ->label('Приветствие текст')
                            ->toolbarButtons(['bold', 'italic', 'strike', 'link'])
                            ->rules([
                                fn (RichEditor $component): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                                    if (blank($value)) {
                                        return;
                                    }

                                    $html = is_string($value) ? $value : $component->getTipTapEditor()->setContent($value)->getHtml();

                                    $cleanText = str_replace(['</p>', '<br>', '<br/>', '<br />'], ["\n\n", "\n", "\n", "\n"], $html);
                                    $cleanText = trim(strip_tags($cleanText, '<b><strong><i><em><u><ins><s><strike><del><a><code><pre>'));

                                    $plainText = html_entity_decode(strip_tags($cleanText), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                    $length = mb_strlen($plainText);

                                    if ($length > 1024) {
                                        $fail("Итоговый текст для Telegram превышает лимит в 1024 символа (сейчас: {$length}).");
                                    }
                                },
                            ])
                            ->required(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(BotSettingRepository $botSettingRepository): void
    {
        $state = $this->form->getState();
        $oldStart = $botSettingRepository->getValue(BotSettingKeyEnum::StartKey);

        $text = $state['start_text'];
        $filePath = $state['start_file_path'];

        $startMessageDto = StartMessageDto::fromArray([
            'text' => $text,
            'file' => $filePath,
        ]);

        $botSettingRepository->setValue(BotSettingKeyEnum::StartKey, $startMessageDto);

        if ($filePath === null || $filePath !== ($oldStart->file ?? null)) {
            $botSettingRepository->forgetImageCache();
        }

        Notification::make()
            ->title('Настройки сохранены')
            ->success()
            ->send();
    }

    public static function canAccess(): bool
    {
        return auth('web')->user()?->role !== AdminRole::Moderator;
    }
}
