<?php

use App\Services\UpiPaymentUri;

test('UPI payment URI encodes payee fields and keeps the exact rupee amount', function () {
    $uri = app(UpiPaymentUri::class)->generate(
        'merchant@bank',
        'MSP Products & Publishing',
        42,
        12345,
    );

    expect($uri)->toBe(
        'upi://pay?pa=merchant%40bank&pn=MSP%20Products%20%26%20Publishing&am=123.45&cu=INR&tr=42&tn=MSPOrder'
    );
});
