<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Active = 'ACTIVE';
    case Inactive = 'INACTIVE';
    case Blocked = 'BLOCKED';
    case Dormant = 'DORMANT';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::Blocked => 'Blocked',
            self::Dormant => 'Dormant',
        };
    }
}
