<?php

namespace App\Enums;

enum AccountCloseRequestStatus: string
{
    case Pending = 'pending';
    case Resolved = 'resolved';
}
