<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;

class AdminMember
{
    /**
     * Resolve the portal Member profile for the currently authenticated staff user.
     * Filament uses the `admin` guard; portal/API uses `web`.
     */
    public static function resolve(): ?Member
    {
        $admin = auth('admin')->user();

        if ($admin instanceof Admin) {
            return Member::query()->where('email', $admin->email)->first();
        }

        $user = auth()->user();

        return $user instanceof User ? $user->member : null;
    }

    public static function resolveOrAbort(string $message): Member
    {
        $member = self::resolve();

        abort_unless($member instanceof Member, 403, $message);

        return $member;
    }
}
