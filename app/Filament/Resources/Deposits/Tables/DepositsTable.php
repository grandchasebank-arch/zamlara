<?php

namespace App\Filament\Resources\Deposits\Tables;

use App\Exceptions\ApiDomainException;
use App\Models\Deposit;
use App\Models\Member;
use App\Services\DepositService;
use App\States\Deposit\UnderReview;
use App\Support\AdminMember;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\View;

class DepositsTable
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
                    ->description(fn (?Deposit $record) => $record?->member?->email),
                TextColumn::make('amount')->money('USD')->sortable(),
                TextColumn::make('method')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),
                TextColumn::make('reference')->placeholder('—')->limit(24),
                ImageColumn::make('proof_preview')
                    ->label('Proof')
                    ->getStateUsing(fn (Deposit $record): ?string => $record->isImageProof() ? $record->proofUrl() : null)
                    ->height(48)
                    ->defaultImageUrl(null)
                    ->extraImgAttributes(['class' => 'rounded object-cover']),
                TextColumn::make('proof_path')
                    ->label('File')
                    ->formatStateUsing(fn (Deposit $record): string => $record->isImageProof() ? 'Image' : 'PDF')
                    ->badge()
                    ->color(fn (Deposit $record): string => $record->isImageProof() ? 'success' : 'gray'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => str($state?->getValue() ?? '')->headline())
                    ->color(fn ($state): string => match ($state?->getValue()) {
                        'confirmed' => 'success',
                        'rejected' => 'danger',
                        'under_review' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'under_review' => 'Under review',
                        'confirmed' => 'Confirmed',
                        'rejected' => 'Rejected',
                    ])
                    ->default('under_review'),
            ])
            ->recordActions([
                Action::make('viewProof')
                    ->label('View proof')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(fn (?Deposit $record): bool => $record !== null && filled($record->proof_path) && $record->proofUrl() !== null)
                    ->modalHeading('Deposit proof')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (Deposit $record) => View::make('filament.deposits.proof-preview', [
                        'deposit' => $record,
                        'url' => $record->proofUrl(),
                    ])),
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->visible(fn (?Deposit $record): bool => $record !== null && $record->status->equals(UnderReview::class))
                    ->form([
                        Textarea::make('admin_note')->label('Admin note')->rows(2),
                    ])
                    ->action(function (Deposit $record, array $data, DepositService $deposits): void {
                        try {
                            $deposits->approve($record, self::reviewer(), $data['admin_note'] ?? null);
                            Notification::make()->success()->title('Deposit approved')->send();
                        } catch (ApiDomainException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->visible(fn (?Deposit $record): bool => $record !== null && $record->status->equals(UnderReview::class))
                    ->form([
                        Textarea::make('admin_note')->label('Admin note')->rows(2),
                    ])
                    ->action(function (Deposit $record, array $data, DepositService $deposits): void {
                        try {
                            $deposits->reject($record, self::reviewer(), $data['admin_note'] ?? null);
                            Notification::make()->success()->title('Deposit rejected')->send();
                        } catch (ApiDomainException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();
                        }
                    }),
            ]);
    }

    private static function reviewer(): Member
    {
        return AdminMember::resolveOrAbort('Admin member profile required to review deposits. Link a member with the same email as this admin account.');
    }
}
