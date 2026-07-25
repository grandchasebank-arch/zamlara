<?php

namespace App\Filament\Resources\AccountCloseRequests\Tables;

use App\Enums\AccountCloseRequestStatus;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AccountCloseRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('member.name')->label('Member')->searchable(),
                TextColumn::make('member.email')->label('Email')->searchable(),
                TextColumn::make('note')->limit(60)->wrap(),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('resolved_at')->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(AccountCloseRequestStatus::cases())->mapWithKeys(
                        fn (AccountCloseRequestStatus $status) => [$status->value => ucfirst($status->value)],
                    )->all()),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('Mark resolved')
                    ->visible(fn ($record) => $record->status === AccountCloseRequestStatus::Pending)
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->update([
                            'status' => AccountCloseRequestStatus::Resolved,
                            'resolved_at' => now(),
                        ]);

                        Notification::make()->title('Request marked resolved')->success()->send();
                    }),
            ]);
    }
}
