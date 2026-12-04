<?php

namespace App\Filament\Resources\ServiceSubmissions\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServiceSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('submission_title')
                    ->searchable()
                    ->label('Название заявки'),
                TextColumn::make('service_title')
                    ->searchable()
                    ->label('Название услуги'),
                TextColumn::make('type')
                    ->searchable()
                    ->label('Тип')
                    ->badge(),
                TextColumn::make('status')
                    ->searchable()
                    ->label('Статус')
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([

            ]);
    }
}
