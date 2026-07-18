<?php

namespace App\Filament\Resources\AppNotifications\Pages;

use App\Filament\Resources\AppNotifications\AppNotificationResource;
use App\Models\Member;
use App\Services\NotificationService;
use Filament\Resources\Pages\CreateRecord;

class CreateAppNotification extends CreateRecord
{
    protected static string $resource = AppNotificationResource::class;

    protected bool $sendEmail = false;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->sendEmail = (bool) ($data['send_email'] ?? false);
        unset($data['send_email']);

        $data['read'] = false;
        $data['created_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! $this->sendEmail) {
            return;
        }

        $member = Member::query()->find($this->record->member_id);

        if ($member === null) {
            return;
        }

        app(NotificationService::class)->sendMemberEmail(
            $member,
            (string) $this->record->title,
            (string) $this->record->message,
        );
    }
}
