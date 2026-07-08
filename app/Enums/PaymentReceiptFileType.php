<?php

namespace App\Enums;

enum PaymentReceiptFileType: string
{
    case Pdf = 'pdf';
    case Image = 'image';
}
