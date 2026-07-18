<?php

namespace App\Filament\Widgets;

use App\Enums\MemberStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UpgradeRequestStatus;
use App\Filament\Resources\AppNotifications\AppNotificationResource;
use App\Filament\Resources\Deposits\DepositResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\UpgradeRequests\UpgradeRequestResource;
use App\Models\AppNotification;
use App\Models\Deposit;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\States\Deposit\UnderReview as DepositUnderReview;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOverviewStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $totalUsers = Member::query()->count();
        $activeUsers = Member::query()
            ->where('status', MemberStatus::Active)
            ->count();

        $pendingApplications = UpgradeRequest::query()
            ->where('status', UpgradeRequestStatus::UnderReview)
            ->count();

        $pendingDeposits = Deposit::query()
            ->whereState('status', DepositUnderReview::class)
            ->count();

        $pendingReceipts = PaymentReceipt::query()
            ->where('status', PaymentReceiptStatus::PendingReview)
            ->count();

        $unreadNotifications = AppNotification::query()
            ->where('read', false)
            ->count();

        return [
            Stat::make('Users', $totalUsers)
                ->description("{$activeUsers} active")
                ->url(MemberResource::getUrl('index')),
            Stat::make('Pending deposits', $pendingDeposits)
                ->description('Awaiting review')
                ->url(DepositResource::getUrl('index')),
            Stat::make('Pending applications', $pendingApplications)
                ->description('Upgrade requests under review')
                ->url(UpgradeRequestResource::getUrl('index')),
            Stat::make('Pending receipts', $pendingReceipts)
                ->description('Payment proofs awaiting review')
                ->url(UpgradeRequestResource::getUrl('index')),
            Stat::make('Unread notifications', $unreadNotifications)
                ->description('Member inbox unread')
                ->url(AppNotificationResource::getUrl('index')),
        ];
    }
}
