<?php

namespace App\Filament\Resources\UpgradeRequests\Pages;

use App\Enums\UpgradeRequestStatus;
use App\Filament\Resources\UpgradeRequests\UpgradeRequestResource;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Services\UpgradeRequestService;
use App\Support\AdminMember;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUpgradeRequest extends EditRecord
{
    protected static string $resource = UpgradeRequestResource::class;

    protected function getHeaderActions(): array
    {
        $upgradeService = app(UpgradeRequestService::class);

        return [
            Action::make('approve')
                ->label('Approve upgrade')
                ->color('success')
                ->icon('heroicon-o-check-badge')
                ->visible(fn (): bool => $this->record->status === UpgradeRequestStatus::UnderReview)
                ->disabled(fn () => ! $upgradeService->canApprove($this->record))
                ->tooltip(fn () => $upgradeService->canApprove($this->record)
                    ? null
                    : 'Member wallet balance is below the tier price.')
                ->requiresConfirmation()
                ->action(function (UpgradeRequestService $upgradeService): void {
                    if (! $upgradeService->canApprove($this->record)) {
                        Notification::make()->danger()->title('Insufficient wallet balance')->send();

                        return;
                    }

                    $reviewer = $this->reviewerMember();

                    if ($reviewer === null) {
                        Notification::make()->danger()->title('Admin member profile required')->send();

                        return;
                    }

                    $this->record->update([
                        'status' => UpgradeRequestStatus::Approved,
                        'reviewed_by' => $reviewer->id,
                        'reviewed_at' => now(),
                    ]);

                    $upgradeService->applyApprovedUpgrade($this->record->fresh(), $reviewer);

                    Notification::make()->success()->title('Upgrade approved')->send();

                    $this->refreshFormData(['status', 'reviewed_at', 'reviewed_by']);
                }),
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var UpgradeRequest $record */
        $oldStatus = $record->status;
        $reviewer = $this->reviewerMember();

        if ($reviewer !== null) {
            $data['reviewed_by'] = $reviewer->id;
            $data['reviewed_at'] = now();
        }

        if (
            ($data['status'] ?? null) === UpgradeRequestStatus::Approved->value
            && $oldStatus !== UpgradeRequestStatus::Approved
            && ! app(UpgradeRequestService::class)->canApprove($record)
        ) {
            Notification::make()->danger()->title('Insufficient wallet balance to approve')->send();

            $data['status'] = $oldStatus;
        }

        $record->update($data);

        if (
            $record->status === UpgradeRequestStatus::Approved
            && $oldStatus !== UpgradeRequestStatus::Approved
            && $reviewer !== null
        ) {
            app(UpgradeRequestService::class)->applyApprovedUpgrade($record, $reviewer);
        }

        return $record;
    }

    private function reviewerMember(): ?Member
    {
        return AdminMember::resolve();
    }
}
