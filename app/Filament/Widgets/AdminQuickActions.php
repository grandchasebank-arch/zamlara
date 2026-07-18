<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AppNotifications\AppNotificationResource;
use App\Filament\Resources\Deposits\DepositResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\UpgradeRequests\UpgradeRequestResource;
use Filament\Widgets\Widget;

class AdminQuickActions extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.admin-quick-actions';

    /**
     * @return list<array{label: string, description: string, url: string}>
     */
    public function getActions(): array
    {
        return [
            [
                'label' => 'Manage Users',
                'description' => 'Customers, tiers, and profiles',
                'url' => MemberResource::getUrl('index'),
            ],
            [
                'label' => 'Review Upgrades',
                'description' => 'Applications awaiting decision',
                'url' => UpgradeRequestResource::getUrl('index'),
            ],
            [
                'label' => 'Review Deposits',
                'description' => 'Wallet deposits under review',
                'url' => DepositResource::getUrl('index'),
            ],
            [
                'label' => 'Send Notification',
                'description' => 'Message one or many members',
                'url' => AppNotificationResource::getUrl('create'),
            ],
        ];
    }
}
