<?php

namespace App\Enums;

enum UpgradeRequestStatus: string
{
    case Requested = 'REQUESTED';
    case UnderReview = 'UNDER_REVIEW';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
}
