<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment receipt uploads
    |--------------------------------------------------------------------------
    |
    | Private disk for member payment proof files. Stored at:
    | {memberId}/{requestId}/{uuid}.{ext}
    |
    */

    'disk' => env('PAYMENT_RECEIPT_DISK', 'payment_receipts'),

    'max_bytes' => 10 * 1024 * 1024,

    'allowed_mimes' => [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ],

];
