<?php

namespace App\Services;

class UpiPaymentUri
{
    public function generate(
        string $payeeVpa,
        string $payeeName,
        int $orderId,
        int $amountInPaise,
    ): string {
        return 'upi://pay?'.http_build_query([
            'pa' => $payeeVpa,
            'pn' => $payeeName,
            'am' => intdiv($amountInPaise, 100).'.'.str_pad(
                (string) ($amountInPaise % 100),
                2,
                '0',
                STR_PAD_LEFT
            ),
            'cu' => 'INR',
            'tr' => (string) $orderId,
            'tn' => 'MSPOrder',
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
