<?php

namespace App\Filament\Resources\UpgradeRequests\Pages;

use App\Enums\UpgradeRequestStatus;
use App\Filament\Resources\UpgradeRequests\UpgradeRequestResource;
use App\Models\Member;
use App\Models\UpgradeRequest;
use App\Services\UpgradeRequestService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUpgradeRequest extends EditRecord
{
    protected static string $resource = UpgradeRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
        return auth()->user()?->member;
    }
}
