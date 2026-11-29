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
            'start_photo_path' => $start->photo,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Приветственное сообщение')
                    ->schema([
                        FileUpload::make('start_photo_path')
                            ->label('Приветственное изображение')
                            ->image()
                            ->disk('public')
                            ->directory('bot'),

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
        $photoPath = $state['start_photo_path'];

        $startMessageDto = StartMessageDto::fromArray([
            'text' => $text,
            'photo' => $photoPath,
        ]);

        $botSettingRepository->setValue(BotSettingKeyEnum::StartKey, $startMessageDto);

        if ($photoPath === null || $photoPath !== ($oldStart->photo ?? null)) {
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
