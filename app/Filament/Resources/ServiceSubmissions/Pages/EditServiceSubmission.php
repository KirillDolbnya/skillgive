<?php

namespace App\Filament\Resources\ServiceSubmissions\Pages;

use App\Enums\ServiceSubmissionStatus;
use App\Filament\Resources\ServiceSubmissions\ServiceSubmissionResource;
use App\Models\ServiceSubmission;
use App\UseCases\ServiceSubmission\ApproveServiceSubmission\ApproveServiceSubmission;
use App\UseCases\ServiceSubmission\DeniedServiceSubmission\DeniedServiceSubmission;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\Locked;

class EditServiceSubmission extends EditRecord
{
    protected static string $resource = ServiceSubmissionResource::class;

    protected function getFormActions(): array
    {
        return [];
    }

    #[Locked]
    public ?int $loadedVersion = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var ServiceSubmission $submission */
        $submission = $this->getRecord();

        $this->loadedVersion = $submission->version;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('denied')
                ->label('Отказать')
                ->color('danger')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (ServiceSubmission $record): bool => $record->status === ServiceSubmissionStatus::Pending)
                ->schema([
                    Textarea::make('rejection_reason')
                        ->label('Причина отказа')
                        ->required()
                        ->minLength(5)
                        ->maxLength(1000),
                ])
                ->action(function (ServiceSubmission $record, array $data, DeniedServiceSubmission $deniedServiceSubmission): void {
                    ($deniedServiceSubmission)($record, $data['rejection_reason'], $this->loadedVersion);

                    Notification::make()
                        ->title('Заявка отклонена')
                        ->warning()
                        ->send();
                }),

            Action::make('Approve')
                ->label('Одобрить')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (ServiceSubmission $record): bool => $record->status === ServiceSubmissionStatus::Pending)
                ->action(function (ServiceSubmission $record, ApproveServiceSubmission $approveServiceSubmission): void {
                    ($approveServiceSubmission)($record, $this->loadedVersion);

                    Notification::make()
                        ->title('Заявка одобрена')
                        ->success()
                        ->send();
                }),
        ];
    }
}
