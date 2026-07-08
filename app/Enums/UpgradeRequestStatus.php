<?php

namespace App\Enums;

enum UpgradeRequestStatus: string
{
    case Requested = 'REQUESTED';
    case AwaitingPayment = 'AWAITING_PAYMENT';
    case PaymentSubmitted = 'PAYMENT_SUBMITTED';
    case UnderReview = 'UNDER_REVIEW';
    case PartiallyPaid = 'PARTIALLY_PAID';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Pending = 'PENDING';
}
