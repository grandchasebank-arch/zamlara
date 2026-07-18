<?php

return [

    'disk' => env('DEPOSITS_DISK', 'deposits'),

    'max_bytes' => (int) env('DEPOSITS_MAX_BYTES', 10 * 1024 * 1024),

    'allowed_mimes' => [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ],

    /*
    |--------------------------------------------------------------------------
    | Quick amount chips on /deposits/new
    |--------------------------------------------------------------------------
    */
    'quick_amounts' => array_values(array_filter(array_map(
        'floatval',
        array_map('trim', explode(',', (string) env('DEPOSITS_QUICK_AMOUNTS', '50,100,250,500,1000,2500')))
    ), fn (float $amount) => $amount > 0)),

    /*
    |--------------------------------------------------------------------------
    | Payment methods (manual proof only — no gateways in this phase)
    |--------------------------------------------------------------------------
    |
    | icon = Iconify string with brand colors (cryptocurrency-color:*, logos:*).
    | pay_to.copyable = false for display-only rows (Asset / Network).
    | Reference IDs are not collected — proof upload is enough.
    |
    */
    'methods' => [
        'bank_transfer' => [
            'enabled' => true,
            'label' => 'Bank transfer',
            'description' => 'Wire / local bank deposit',
            'icon' => env('DEPOSITS_BANK_ICON', 'twemoji:bank'),
            'reference_label' => 'Bank reference number',
            'reference_required' => false,
            'instructions' => 'Transfer the exact amount to the bank account below, then upload your payment proof.',
            'pay_to' => [
                ['label' => 'Bank name', 'value' => env('DEPOSITS_BANK_NAME', 'Example Bank'), 'copyable' => true],
                ['label' => 'Account name', 'value' => env('DEPOSITS_BANK_ACCOUNT_NAME', 'Zamlara Ltd'), 'copyable' => true],
                ['label' => 'Account number', 'value' => env('DEPOSITS_BANK_ACCOUNT_NUMBER', '0000000000'), 'copyable' => true],
                ['label' => 'SWIFT / BIC', 'value' => env('DEPOSITS_BANK_SWIFT', ''), 'copyable' => true],
            ],
        ],
        'usdt' => [
            'enabled' => true,
            'label' => 'USDT',
            'description' => 'Tether — TRC20 by default',
            'icon' => env('DEPOSITS_USDT_ICON', 'cryptocurrency-color:usdt'),
            'reference_label' => 'Transaction ID (TXID)',
            'reference_required' => false,
            'instructions' => 'Send the exact USDT amount to the wallet below on the listed network, then upload your payment proof.',
            'pay_to' => [
                ['label' => 'Asset', 'value' => 'USDT', 'copyable' => false],
                ['label' => 'Network', 'value' => env('DEPOSITS_USDT_NETWORK', 'TRC20'), 'copyable' => false],
                ['label' => 'Wallet address', 'value' => env('DEPOSITS_USDT_ADDRESS', 'ReplaceWithYourUsdtAddress'), 'copyable' => true],
            ],
        ],
        'bitcoin' => [
            'enabled' => true,
            'label' => 'Bitcoin',
            'description' => 'BTC on-chain',
            'icon' => env('DEPOSITS_BTC_ICON', 'cryptocurrency-color:btc'),
            'reference_label' => 'Transaction ID (TXID)',
            'reference_required' => false,
            'instructions' => 'Send the exact BTC amount to the wallet below, then upload your payment proof.',
            'pay_to' => [
                ['label' => 'Asset', 'value' => 'BTC', 'copyable' => false],
                ['label' => 'Network', 'value' => env('DEPOSITS_BTC_NETWORK', 'Bitcoin'), 'copyable' => false],
                ['label' => 'Wallet address', 'value' => env('DEPOSITS_BTC_ADDRESS', 'ReplaceWithYourBtcAddress'), 'copyable' => true],
            ],
        ],
        'paypal' => [
            'enabled' => true,
            'label' => 'PayPal',
            'description' => 'Send as Friends & Family when possible',
            'icon' => env('DEPOSITS_PAYPAL_ICON', 'logos:paypal'),
            'reference_label' => 'PayPal transaction ID',
            'reference_required' => false,
            'instructions' => 'Send the exact amount via PayPal to the account below, then upload your payment proof.',
            'pay_to' => [
                ['label' => 'PayPal email', 'value' => env('DEPOSITS_PAYPAL_EMAIL', 'payments@example.com'), 'copyable' => true],
                ['label' => 'Account name', 'value' => env('DEPOSITS_PAYPAL_NAME', 'Zamlara Ltd'), 'copyable' => true],
            ],
        ],
    ],

];
