<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AdminNavigationGroup implements HasLabel
{
    case UserManagement;
    case Operations;
    case Membership;
    case Communications;
    case Content;
    case System;

    public function getLabel(): string
    {
        return match ($this) {
            self::UserManagement => 'Users & Accounts',
            self::Operations => 'Applications & Payments',
            self::Membership => 'Membership Catalog',
            self::Communications => 'Communications',
            self::Content => 'Content',
            self::System => 'System',
        };
    }
}
