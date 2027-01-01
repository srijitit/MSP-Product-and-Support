<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPaymentAudit;
use App\Services\OrderEmailDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpiPaymentVerificationController
{
    public function verify(
        Request $request,
        Order $order,
        OrderEmailDispatcher $emailDispatcher,
    ) {
        $result = DB::transaction(function () use ($order, $request): string {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_mode !== 'upi') {
                abort(404);
            }

            if ($lockedOrder->payment_status === 'verified') {
                return 'already_verified';
            }

            if (
                $lockedOrder->payment_status !== 'awaiting_verification'
                || $lockedOrder->status === 'cancelled'
            ) {
                abort(409, 'This order cannot be verified in its current state.');
            }

            $adminId = (int) $request->session()->get('admin_id');
            $lockedOrder->forceFill([
                'payment_status' => 'verified',
                'payment_verified_at' => now(),
                'payment_verified_by_admin_id' => $adminId,
                'status' => 'confirmed',
            ])->save();

            OrderPaymentAudit::create([
                'order_id' => $lockedOrder->id,
                'admin_id' => $adminId,
                'event' => 'verified',
                'utr' => $lockedOrder->utr,
                'occurred_at' => now(),
            ]);

            return 'verified';
        });

        if ($result === 'already_verified') {
            return redirect()->route('admin.orders')
                ->with('success', 'This UPI payment was already verified.');
        }

        $emailDispatcher->dispatch($order->fresh(['items.menu']));

        return redirect()->route('admin.orders')
            ->with('success', 'UPI payment verified and order confirmed.');
    }
}
