<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StoreSetting;
use App\Services\InvoiceTaxCalculator;
use App\Services\OrderEmailDispatcher;
use App\Services\OrderPricingService;
use App\Services\UpiPaymentUri;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderApiController extends Controller
{
    public function store(
        Request $request,
        OrderEmailDispatcher $emailDispatcher,
        OrderPricingService $pricingService,
        UpiPaymentUri $upiPaymentUri,
    ) {
        $idempotencyKey = trim((string) $request->header('Idempotency-Key', ''));
        if (! Str::isUuid($idempotencyKey)) {
            throw ValidationException::withMessages([
                'Idempotency-Key' => 'A valid idempotency key is required.',
            ]);
        }
        $idempotencyKey = strtolower($idempotencyKey);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'string', 'email:rfc,filter', 'max:254'],
            'phone' => ['nullable', 'string', 'max:20'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'landmark' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_mode' => ['nullable', 'in:cash_on_delivery,upi'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.variant_id' => ['nullable', 'string', 'max:100'],
            'items.*.add_on_ids' => ['nullable', 'array'],
            'items.*.add_on_ids.*' => ['required', 'string', 'max:100'],
            'items.*.customizations' => ['nullable', 'array'],
            'items.*.customizations.*.id' => ['required', 'string', 'max:100'],
            'items.*.customizations.*.option_id' => ['required', 'string', 'max:100'],
            'items.*.special_instructions' => ['nullable', 'string', 'max:200'],
        ]);
        $validated['payment_mode'] = $validated['payment_mode'] ?? 'cash_on_delivery';
        $requestFingerprint = hash('sha256', json_encode($validated, JSON_THROW_ON_ERROR));
        $paymentToken = $validated['payment_mode'] === 'upi'
            ? hash_hmac('sha256', 'order-payment:'.$idempotencyKey, (string) config('app.key'))
            : null;
        $wasCreated = false;

        try {
            $order = DB::transaction(function () use (
                $validated,
                $idempotencyKey,
                $requestFingerprint,
                $paymentToken,
                $pricingService,
                $upiPaymentUri,
                &$wasCreated,
            ) {
                $existing = Order::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if (! hash_equals((string) $existing->request_fingerprint, $requestFingerprint)) {
                        abort(409, 'This idempotency key was already used for a different order.');
                    }

                    return $existing->load('items.menu');
                }

                $storeSettings = StoreSetting::current();
                $pricing = $pricingService->price($validated['items']);
                if ($pricing['total_paise'] <= 0) {
                    return $this->paymentEligibilityError(
                        'INVALID_ORDER_TOTAL',
                        'The order total must be greater than ₹0.00.'
                    );
                }

                if ($validated['payment_mode'] === 'cash_on_delivery') {
                    if (! $storeSettings->cod_enabled) {
                        return $this->paymentEligibilityError(
                            'COD_DISABLED',
                            'Cash on Delivery is not currently available. Please choose Direct UPI payment.'
                        );
                    }

                    $codMaximumPaise = (int) round(
                        (float) $storeSettings->cod_max_order_amount * 100
                    );
                    if ($pricing['total_paise'] > $codMaximumPaise) {
                        return $this->paymentEligibilityError(
                            'COD_MAX_AMOUNT_EXCEEDED',
                            'Cash on Delivery is available only for orders up to ₹'
                                .number_format($codMaximumPaise / 100, 2, '.', '')
                                .'. Please choose Direct UPI payment.'
                        );
                    }
                }

                if (
                    $validated['payment_mode'] === 'upi'
                    && (
                        ! $storeSettings->upi_enabled
                        || ! $storeSettings->merchant_upi_id
                        || ! $storeSettings->merchant_payee_name
                    )
                ) {
                    throw ValidationException::withMessages([
                        'payment_mode' => 'UPI payments are not currently available.',
                    ]);
                }

                $order = Order::create([
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'delivery_address' => $validated['delivery_address'].(
                        filled($validated['landmark'] ?? null)
                            ? "\nLandmark: ".$validated['landmark']
                            : ''
                    ),
                    'notes' => $validated['notes'] ?? null,
                    'status' => $validated['payment_mode'] === 'upi'
                        ? 'pending_payment_verification'
                        : 'pending',
                    'total' => number_format($pricing['total_paise'] / 100, 2, '.', ''),
                    'delivery_fee' => number_format($pricing['delivery_fee_paise'] / 100, 2, '.', ''),
                    'payment_mode' => $validated['payment_mode'],
                    'payment_status' => $validated['payment_mode'] === 'upi'
                        ? 'awaiting_verification'
                        : 'not_required',
                    'idempotency_key' => $idempotencyKey,
                    'request_fingerprint' => $requestFingerprint,
                    'payment_confirmation_token_hash' => $paymentToken
                        ? hash('sha256', $paymentToken)
                        : null,
                ]);

                if ($validated['payment_mode'] === 'upi') {
                    $order->forceFill([
                        'upi_payment_uri' => $upiPaymentUri->generate(
                            $storeSettings->merchant_upi_id,
                            $storeSettings->merchant_payee_name,
                            (int) $order->id,
                            $pricing['total_paise'],
                        ),
                    ])->save();
                }

                foreach ($pricing['items'] as $itemIndex => $pricedItem) {
                    $menu = $pricedItem['menu'];
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_id' => $menu->id,
                        'quantity' => $pricedItem['quantity'],
                        'price' => number_format($pricedItem['unit_price_paise'] / 100, 2, '.', ''),
                        'total' => number_format($pricedItem['line_total_paise'] / 100, 2, '.', ''),
                        'gst_applicable' => $menu->gst_applicable,
                        'gst_rate' => $menu->gst_rate,
                        'customizations' => $pricedItem['customizations'],
                        'special_instructions' => $validated['items'][$itemIndex]['special_instructions'] ?? null,
                    ]);
                }

                $wasCreated = true;

                return $order->load('items.menu');
            });
            if ($order instanceof JsonResponse) {
                return $order;
            }
        } catch (QueryException $exception) {
            if (
                ! in_array((string) $exception->getCode(), ['23000', '23505'], true)
                || ! str_contains(strtolower($exception->getMessage()), 'idempotency_key')
            ) {
                throw $exception;
            }

            $order = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if (! $order) {
                throw $exception;
            }

            if (! hash_equals((string) $order->request_fingerprint, $requestFingerprint)) {
                abort(409, 'This idempotency key was already used for a different order.');
            }

            $order->load('items.menu');
        }

        if ($wasCreated && $order->payment_mode === 'cash_on_delivery') {
            $emailDispatcher->dispatch($order);
        }

        $gstBreakdown = app(InvoiceTaxCalculator::class)->forOrder($order);
        $upiParameters = [];
        $upiQuery = $order->upi_payment_uri
            ? parse_url($order->upi_payment_uri, PHP_URL_QUERY)
            : null;
        if (is_string($upiQuery)) {
            parse_str($upiQuery, $upiParameters);
        }
        $payload = [
            'id' => $order->id,
            'customer_name' => $order->customer_name,
            'phone' => $order->phone,
            'delivery_address' => $order->delivery_address,
            'notes' => $order->notes,
            'status' => $order->status,
            'payment_mode' => $order->payment_mode,
            'payment_status' => $order->payment_status,
            'payment_verified_at' => $order->payment_verified_at?->toISOString(),
            'utr' => $order->utr,
            'delivery_fee' => (float) $order->delivery_fee,
            'total' => round((float) $order->total, 2),
            'upi_payment_uri' => $order->upi_payment_uri,
            'upi_payee_name' => $upiParameters['pn'] ?? null,
            'upi_id' => $upiParameters['pa'] ?? null,
            'payment_confirmation_token' => $paymentToken,
            'items' => $order->items->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'menu_id' => $item->menu_id,
                'name' => $item->menu?->name_en ?: $item->menu?->name,
                'quantity' => $item->quantity,
                'price' => (float) $item->price,
                'total' => (float) $item->total,
                'customizations' => $item->customizations,
                'special_instructions' => $item->special_instructions,
                'gst_applicable' => (bool) ($item->gst_applicable ?? $item->menu?->gst_applicable),
                'gst_rate' => (float) ($item->gst_rate ?? $item->menu?->gst_rate ?? 0),
            ])->values(),
            'gst_breakdown' => $gstBreakdown,
        ];

        return response()->json($payload, $wasCreated ? 201 : 200);
    }

    public function index()
    {
        $orders = Order::with('items.menu')->latest()->get();

        return response()->json($orders);
    }

    public function show(Order $order)
    {
        $order->load('items.menu');

        return response()->json($order);
    }

    private function paymentEligibilityError(string $code, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'code' => $code,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], 400);
    }
}
