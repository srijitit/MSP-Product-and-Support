<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderPaymentAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpiPaymentClaimController extends Controller
{
    public function store(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'payment_confirmation_token' => ['required', 'string', 'size:64'],
            'utr' => ['nullable', 'string', 'regex:/^\d{12}$/'],
        ]);

        if (
            $order->payment_mode !== 'upi'
            || ! $order->payment_confirmation_token_hash
            || ! hash_equals(
                (string) $order->payment_confirmation_token_hash,
                hash('sha256', $validated['payment_confirmation_token'])
            )
        ) {
            abort(403, 'The payment confirmation token is invalid.');
        }

        $order = DB::transaction(function () use ($order, $validated): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_status === 'verified') {
                throw ValidationException::withMessages([
                    'utr' => 'This payment has already been verified.',
                ]);
            }

            if ($lockedOrder->payment_status !== 'awaiting_verification') {
                abort(409, 'This order is not awaiting UPI verification.');
            }

            $lockedOrder->forceFill([
                'utr' => $validated['utr'] ?? null,
                'payment_claimed_at' => now(),
            ])->save();

            OrderPaymentAudit::create([
                'order_id' => $lockedOrder->id,
                'admin_id' => null,
                'event' => filled($validated['utr'] ?? null) ? 'utr_submitted' : 'payment_claimed',
                'utr' => $validated['utr'] ?? null,
                'occurred_at' => now(),
            ]);

            return $lockedOrder;
        });

        return response()->json([
            'id' => $order->id,
            'payment_status' => $order->payment_status,
            'utr' => $order->utr,
            'payment_claimed_at' => $order->payment_claimed_at?->toISOString(),
        ]);
    }
}
