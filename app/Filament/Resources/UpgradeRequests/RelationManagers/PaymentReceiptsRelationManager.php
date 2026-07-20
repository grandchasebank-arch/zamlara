<?php

namespace App\Filament\Resources\UpgradeRequests\RelationManagers;

use App\Enums\PaymentReceiptStatus;
use App\Exceptions\ApiDomainException;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Services\ReceiptReviewService;
use App\Support\AdminMember;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentReceiptsRelationManager extends RelationManager
{
    protected static string $relationship = 'paymentReceipts';

    protected static ?string $title = 'Payment receipts';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('amount_claimed')->money('USD')->label('Amount'),
                TextColumn::make('status')->badge(),
                TextColumn::make('file_url')->label('File')->url(fn (PaymentReceipt $record): ?string => $record->file_url)->openUrlInNewTab(),
                TextColumn::make('submitted_at')->dateTime(),
                TextColumn::make('reviewed_at')->dateTime()->placeholder('—'),
                TextColumn::make('admin_note')->limit(40)->placeholder('—'),
            ])
            ->recordActions([
                Action::make('accept')
                    ->label('Accept')
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->visible(fn (PaymentReceipt $record): bool => $record->status === PaymentReceiptStatus::PendingReview)
                    ->form([
                        Textarea::make('admin_note')->label('Admin note')->rows(2),
                    ])
                    ->action(function (PaymentReceipt $record, array $data, ReceiptReviewService $reviews): void {
                        try {
                            $reviews->accept($record, $this->reviewer(), $data['admin_note'] ?? null);
                            Notification::make()->success()->title('Receipt accepted')->send();
                        } catch (ApiDomainException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->visible(fn (PaymentReceipt $record): bool => $record->status === PaymentReceiptStatus::PendingReview)
                    ->form([
                        Textarea::make('admin_note')->label('Admin note')->rows(2),
                    ])
                    ->action(function (PaymentReceipt $record, array $data, ReceiptReviewService $reviews): void {
                        try {
                            $reviews->reject($record, $this->reviewer(), $data['admin_note'] ?? null);
                            Notification::make()->success()->title('Receipt rejected')->send();
                        } catch (ApiDomainException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();
                        }
                    }),
            ]);
    }

    private function reviewer(): Member
    {
        return AdminMember::resolveOrAbort('Admin member profile required to review receipts. Link a member with the same email as this admin account.');
    }
}
