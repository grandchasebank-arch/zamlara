<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AdminNavigationGroup implements HasLabel
{
    case Content;
    case UserManagement;
    case System;

    public function getLabel(): string
    {
        return match ($this) {
            self::Content => 'Content',
            self::UserManagement => 'User Management',
            self::System => 'System',
        };
    }
}
