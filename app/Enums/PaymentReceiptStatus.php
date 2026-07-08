<?php

namespace App\Enums;

enum PaymentReceiptStatus: string
{
    case PendingReview = 'PENDING_REVIEW';
    case Accepted = 'ACCEPTED';
    case Rejected = 'REJECTED';
}
