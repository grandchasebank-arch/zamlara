<?php

namespace App\Filament\Resources\UpgradeRequests\Tables;

use App\Enums\UpgradeRequestStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UpgradeRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('member.name')
                    ->label('Member')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->member?->email),
                TextColumn::make('from_tier')->label('From'),
                TextColumn::make('to_tier')->label('To'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (UpgradeRequestStatus $state): string => match ($state) {
                        UpgradeRequestStatus::Approved => 'success',
                        UpgradeRequestStatus::Rejected => 'danger',
                        UpgradeRequestStatus::PaymentSubmitted, UpgradeRequestStatus::UnderReview => 'warning',
                        UpgradeRequestStatus::PartiallyPaid => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('amount_paid')->money('USD')->label('Paid'),
                TextColumn::make('total_amount')->money('USD')->label('Total'),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        UpgradeRequestStatus::Requested->value => 'Requested',
                        UpgradeRequestStatus::AwaitingPayment->value => 'Awaiting payment',
                        UpgradeRequestStatus::PaymentSubmitted->value => 'Payment submitted',
                        UpgradeRequestStatus::UnderReview->value => 'Under review',
                        UpgradeRequestStatus::PartiallyPaid->value => 'Partially paid',
                        UpgradeRequestStatus::Approved->value => 'Approved',
                        UpgradeRequestStatus::Rejected->value => 'Rejected',
                        UpgradeRequestStatus::Pending->value => 'Pending',
                    ])
                    ->default(UpgradeRequestStatus::PaymentSubmitted->value),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Manage'),
            ]);
    }
}
