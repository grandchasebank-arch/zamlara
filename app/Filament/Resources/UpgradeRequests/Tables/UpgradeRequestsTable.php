<?php

namespace App\Filament\Resources\UpgradeRequests\Tables;

use App\Enums\UpgradeRequestStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UpgradeRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->defaultSort('fully_funded', 'desc')
            ->columns([
                TextColumn::make('member.name')
                    ->label('Member')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->member?->email),
                TextColumn::make('from_tier')->label('From'),
                TextColumn::make('to_tier')->label('To'),
                TextColumn::make('funding')
                    ->label('Funding')
                    ->state(function ($record): string {
                        $price = $record->tierPrice();
                        $balance = $record->member !== null
                            ? $record->member->balanceFloatNum
                            : (float) $record->funded_amount;

                        return '$'.number_format($balance, 2).' / $'.number_format($price, 2);
                    })
                    ->description(fn ($record): string => $record->fully_funded ? 'Fully funded' : 'Underfunded'),
                IconColumn::make('fully_funded')
                    ->label('Funded')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-clock'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (UpgradeRequestStatus $state): string => match ($state) {
                        UpgradeRequestStatus::Approved => 'success',
                        UpgradeRequestStatus::Rejected => 'danger',
                        UpgradeRequestStatus::UnderReview => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        UpgradeRequestStatus::Requested->value => 'Requested',
                        UpgradeRequestStatus::UnderReview->value => 'Under review',
                        UpgradeRequestStatus::Approved->value => 'Approved',
                        UpgradeRequestStatus::Rejected->value => 'Rejected',
                    ])
                    ->default(UpgradeRequestStatus::UnderReview->value),
                SelectFilter::make('fully_funded')
                    ->label('Funding')
                    ->options([
                        '1' => 'Fully funded',
                        '0' => 'Underfunded',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Manage'),
            ]);
    }
}
