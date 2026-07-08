<?php

namespace App\Filament\Widgets;

use App\Enums\MemberStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\UpgradeRequests\UpgradeRequestResource;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $pendingApplications = UpgradeRequest::query()
            ->whereIn('status', [
                UpgradeRequestStatus::PaymentSubmitted,
                UpgradeRequestStatus::UnderReview,
            ])
            ->count();

        $pendingReceipts = PaymentReceipt::query()
            ->where('status', PaymentReceiptStatus::PendingReview)
            ->count();

        $activeMembers = Member::query()
            ->where('status', MemberStatus::Active)
            ->count();

        return [
            Stat::make('Members', Member::query()->count())
                ->description("{$activeMembers} active")
                ->url(MemberResource::getUrl('index')),
            Stat::make('Pending applications', $pendingApplications)
                ->description('Payment submitted or under review')
                ->url(UpgradeRequestResource::getUrl('index')),
            Stat::make('Receipt reviews', $pendingReceipts)
                ->description('Awaiting admin review')
                ->url(UpgradeRequestResource::getUrl('index')),
        ];
    }
}
