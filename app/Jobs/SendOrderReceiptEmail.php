<?php

namespace App\Jobs;

use App\Mail\OrderReceipt;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderReceiptEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public int $timeout = 30;

    public function __construct(public int $orderId) {}

    public function handle(): void
    {
        $order = Order::with('items.menu')->findOrFail($this->orderId);

        if (! $order->customer_email) {
            return;
        }

        try {
            Mail::to($order->customer_email)->send(new OrderReceipt($order));
        } catch (Throwable $exception) {
            Log::warning('Order receipt email attempt failed.', [
                'order_id' => $this->orderId,
                'attempt' => $this->attempts(),
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Order receipt email permanently failed.', [
            'order_id' => $this->orderId,
            'exception' => $exception::class,
        ]);
    }
}
