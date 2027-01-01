<?php

namespace App\Services;

use App\Jobs\SendOrderReceiptEmail;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderEmailDispatcher
{
    public function dispatch(Order $order): void
    {
        if (! config('mail.order_receipts_enabled') || ! $order->customer_email) {
            return;
        }

        try {
            SendOrderReceiptEmail::dispatch($order->id)
                ->onConnection('database')
                ->onQueue('emails');
        } catch (Throwable $exception) {
            Log::warning('Order receipt email could not be queued.', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);
        }
    }
}
