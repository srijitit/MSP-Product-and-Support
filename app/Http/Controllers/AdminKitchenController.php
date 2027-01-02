<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StoreSetting;
use App\Services\CsvSpreadsheetSanitizer;
use App\Services\InvoiceTaxCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminKitchenController extends Controller
{
    private const NEW_ORDER_STATUSES = [
        'pending',
        'pending_payment_verification',
        'confirmed',
    ];

    private const TAB_STATUSES = [
        'new' => self::NEW_ORDER_STATUSES,
        'preparing' => ['preparing'],
        'delivery' => ['out_for_delivery'],
        'completed' => ['delivered', 'completed', 'cancelled'],
        'all' => [
            ...self::NEW_ORDER_STATUSES,
            'preparing',
            'out_for_delivery',
            'delivered',
            'completed',
            'cancelled',
        ],
    ];

    public function index(Request $request): View
    {
        $brandSettings = StoreSetting::current();
        $initialFilters = $this->validatedFilters($request);
        $initialFilters['tab'] = $initialFilters['tab'] ?? 'new';
        $initialFilters['status'] = $initialFilters['status'] ?? '';
        $initialFilters['search'] = $initialFilters['search'] ?? '';
        $initialFilters['sort'] = $initialFilters['sort'] ?? 'newest';
        $initialFilters['page'] = $initialFilters['page'] ?? 1;
        $initialFilters['per_page'] = $initialFilters['per_page'] ?? 20;

        return view('admin.kitchen', [
            'brandSettings' => $brandSettings,
            'adminName' => session('admin_name'),
            'canVerifyPayments' => session('admin_role') === 'owner',
            'statusUrl' => route('admin.orders.status', ['order' => '__ORDER__']),
            'paymentVerifyUrl' => route('admin.orders.upi.verify', ['order' => '__ORDER__']),
            'menuApiUrl' => url('/api/admin/menus'),
            'menuStockUrlTemplate' => url('/api/admin/menus/__MENU__/stock'),
            'streamUrl' => route('admin.kitchen.orders.stream'),
            'exportUrl' => route('admin.kitchen.orders.export'),
            'statusLabels' => Order::STATUS_LABELS,
            'initialFilters' => $initialFilters,
            'invoiceDetails' => [
                'name' => config('brand.name'),
                'phone' => $brandSettings->display_phone,
                'email' => $brandSettings->support_email,
                'gstin' => $brandSettings->business_gstin,
                'footer' => $brandSettings->invoice_footer_note,
            ],
        ]);
    }

    public function stream(Request $request, InvoiceTaxCalculator $taxCalculator): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $countOnly = $request->boolean('count_only');
        $orders = $countOnly ? null : $this->ordersQuery($filters)
            ->paginate(
                (int) ($filters['per_page'] ?? 20),
                ['*'],
                'page',
                (int) ($filters['page'] ?? 1)
            );
        $canSeePaymentReference = session('admin_role') === 'owner';
        $counts = $this->statusCounts();
        $newOrderCount = array_sum(array_map(
            static fn (string $status): int => (int) ($counts[$status] ?? 0),
            self::NEW_ORDER_STATUSES
        ));
        $newOrderIds = $countOnly ? [] : Order::query()
            ->whereIn('status', self::NEW_ORDER_STATUSES)
            ->latest('id')
            ->limit(200)
            ->pluck('id')
            ->map(static fn (int|string $id): int => (int) $id)
            ->all();

        $snapshot = [
            'orders' => $orders?->getCollection()
                ->map(fn (Order $order): array => $this->serializeOrder($order, $taxCalculator, $canSeePaymentReference))
                ->values() ?? collect(),
            'counts' => $counts,
            'new_order_count' => $newOrderCount,
            'new_order_ids' => $newOrderIds,
            'pagination' => [
                'current_page' => $orders?->currentPage() ?? 1,
                'last_page' => max(1, $orders?->lastPage() ?? 1),
                'per_page' => $orders?->perPage() ?? 20,
                'total' => $orders?->total() ?? 0,
            ],
        ];

        return response()->stream(function () use ($snapshot): void {
            echo "retry: 3000\n";
            echo "event: orders.snapshot\n";
            echo 'data: '.json_encode(
                $snapshot,
                JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            )."\n\n";
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, private',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function export(Request $request, InvoiceTaxCalculator $taxCalculator, CsvSpreadsheetSanitizer $sanitizer): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $query = $this->ordersQuery($filters);
        $canSeePaymentReference = session('admin_role') === 'owner';

        return response()->streamDownload(function () use ($query, $taxCalculator, $sanitizer, $canSeePaymentReference): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new \RuntimeException('Unable to open the order CSV export stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'order_id',
                'created_at',
                'customer_name',
                'customer_email',
                'phone',
                'status',
                'payment_mode',
                'payment_status',
                'utr',
                'delivery_address',
                'customer_notes',
                'items',
                'total',
                'delivery_fee',
                'preparation_time_minutes',
                'gst_breakdown',
                'payment_verified_at',
                'payment_verified_by',
            ], ',', '"', '');

            $query->chunk(200, function (Collection $orders) use ($stream, $taxCalculator, $sanitizer, $canSeePaymentReference): void {
                foreach ($orders as $order) {
                    $itemSummary = $order->items->map(function (OrderItem $item): string {
                        $customizations = $item->customizations
                            ? ' ('.json_encode(
                                $item->customizations,
                                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                            ).')'
                            : '';
                        $name = $item->menu?->name_en ?: $item->menu?->name ?? 'Deleted item';
                        $bengaliName = $item->menu?->name_bn;
                        $localizedName = $bengaliName ? $name.' / '.$bengaliName : $name;

                        return $item->quantity.' × '.$localizedName.$customizations;
                    })->implode('; ');
                    $gstSummary = collect($taxCalculator->forOrder($order))
                        ->map(static fn (array $tax): string => number_format($tax['rate'], 2).'%: taxable '
                            .number_format($tax['taxable_amount'], 2).', tax '.number_format($tax['tax_amount'], 2))
                        ->implode('; ');

                    fputcsv($stream, $sanitizer->sanitizeRow([
                        $order->id,
                        $order->created_at?->toIso8601String(),
                        $order->customer_name,
                        $canSeePaymentReference ? $order->customer_email : null,
                        $order->phone,
                        $order->status_label,
                        $order->payment_mode,
                        $order->payment_status,
                        $canSeePaymentReference ? $order->utr : null,
                        $order->delivery_address,
                        $order->notes,
                        $itemSummary,
                        $order->total,
                        $order->delivery_fee,
                        $order->preparation_time,
                        $gstSummary,
                        $order->payment_verified_at?->toIso8601String(),
                        $order->paymentVerifiedBy?->name,
                    ]), ',', '"', '');
                }
            });

            fclose($stream);
        }, 'msp-orders-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'tab' => ['nullable', 'in:'.implode(',', array_keys(self::TAB_STATUSES))],
            'status' => ['nullable', 'in:'.implode(',', array_keys(Order::STATUS_LABELS))],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:newest,oldest'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
            'count_only' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Order>
     */
    private function ordersQuery(array $filters): Builder
    {
        $tab = $filters['tab'] ?? 'new';
        $query = Order::query()
            ->with(['items.menu', 'paymentVerifiedBy'])
            ->whereIn('status', self::TAB_STATUSES[$tab]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $searchQuery) use ($search, $pattern): void {
                if (ctype_digit($search)) {
                    $searchQuery->where('id', (int) $search);
                }

                $searchQuery
                    ->orWhereLike('customer_name', $pattern)
                    ->orWhereLike('customer_email', $pattern)
                    ->orWhereLike('phone', $pattern)
                    ->orWhereLike('delivery_address', $pattern)
                    ->orWhereLike('notes', $pattern)
                    ->orWhereHas('items', function (Builder $itemQuery) use ($pattern): void {
                        $itemQuery->whereLike('special_instructions', $pattern)
                            ->orWhereHas('menu', fn (Builder $menuQuery) => $menuQuery->whereLike('name', $pattern));
                    });
            });
        }

        if (($filters['sort'] ?? 'newest') === 'oldest') {
            $query->oldest('created_at')->oldest('id');
        } else {
            $query->latest('created_at')->latest('id');
        }

        return $query;
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(): array
    {
        $counts = Order::query()
            ->selectRaw('status, COUNT(*) as order_count')
            ->whereIn('status', self::TAB_STATUSES['all'])
            ->groupBy('status')
            ->pluck('order_count', 'status')
            ->all();

        foreach (array_keys(Order::STATUS_LABELS) as $status) {
            $counts[$status] = (int) ($counts[$status] ?? 0);
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeOrder(Order $order, InvoiceTaxCalculator $taxCalculator, bool $canSeePaymentReference): array
    {
        return [
            'id' => $order->id,
            'customer_name' => $order->customer_name,
            'customer_email' => $canSeePaymentReference ? $order->customer_email : null,
            'phone' => $order->phone,
            'delivery_address' => $order->delivery_address,
            'notes' => $order->notes,
            'total' => (float) $order->total,
            'delivery_fee' => (float) $order->delivery_fee,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'status_version' => (int) $order->status_version,
            'rejection_reason' => $order->rejection_reason,
            'preparation_time' => $order->preparation_time,
            'payment_mode' => $order->payment_mode,
            'payment_status' => $order->payment_status,
            'utr' => $canSeePaymentReference ? $order->utr : null,
            'payment_claimed_at' => $order->payment_claimed_at?->toIso8601String(),
            'payment_verified_at' => $order->payment_verified_at?->toIso8601String(),
            'payment_verified_by' => $order->paymentVerifiedBy?->name,
            'created_at' => $order->created_at?->toIso8601String(),
            'gst_breakdown' => $taxCalculator->forOrder($order),
            'items' => $order->items->map(fn (OrderItem $item): array => [
                'name' => $item->menu?->name_en ?: $item->menu?->name ?? 'Deleted item',
                'name_bn' => $item->menu?->name_bn,
                'quantity' => $item->quantity,
                'price' => (float) $item->price,
                'total' => (float) $item->total,
                'gst_applicable' => $item->gst_applicable ?? $item->menu?->gst_applicable ?? false,
                'gst_rate' => (float) ($item->gst_rate ?? $item->menu?->gst_rate ?? 0),
                'customizations' => $item->customizations,
                'special_instructions' => $item->special_instructions,
            ])->all(),
        ];
    }
}
