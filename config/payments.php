<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment Gateway Driver
    |--------------------------------------------------------------------------
    |
    | "sandbox" menyediakan alur pembayaran otomatis tanpa kredensial pihak
    | ketiga (cocok untuk demo). Set ke "manual" untuk menyembunyikan tombol
    | pembayaran online dan hanya memakai unggah bukti transfer.
    |
    */

    'driver' => env('PAYMENT_GATEWAY', 'sandbox'),

    'currency' => 'IDR',

    'sandbox' => [
        'label' => 'AzamPay Sandbox',
        'secret' => env('PAYMENT_SANDBOX_SECRET', 'azam-sandbox-secret'),
    ],

];
