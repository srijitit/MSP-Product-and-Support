<?php

use App\Jobs\SendOrderReceiptEmail;
use App\Mail\OrderReceipt;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderPaymentAudit;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('customer can add food to cart', function () {
    $category = Category::create([
        'name' => 'Desserts',
        'description' => 'Sweet bites',
        'status' => true,
    ]);

    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Chocolate Cake',
        'price' => 8.50,
        'description' => 'Rich dessert',
        'preparation_time' => 10,
        'is_available' => true,
        'is_visible' => true,
    ]);

    $response = $this->postJson('/api/cart/add', [
        'menu_id' => $menu->id,
        'quantity' => 2,
    ]);

    $response->assertOk()
        ->assertJsonPath('items.0.menu_id', $menu->id)
        ->assertJsonPath('items.0.quantity', 2)
        ->assertJsonPath('total', 17);
});

test('customer can place an order', function () {
    $category = Category::create([
        'name' => 'Beverages',
        'description' => 'Cold and warm drinks',
        'status' => true,
    ]);

    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Lemon Tea',
        'price' => 4.25,
        'description' => 'Refreshing tea',
        'preparation_time' => 8,
        'is_available' => true,
        'is_visible' => true,
    ]);

    $response = $this->withHeaders([
        'Idempotency-Key' => '0d9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', [
        'customer_name' => 'Jane Doe',
        'phone' => '0712345678',
        'delivery_address' => '123 Main Street',
        'notes' => 'Extra ice',
        'items' => [
            [
                'menu_id' => $menu->id,
                'quantity' => 2,
            ],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('items.0.name', 'Lemon Tea')
        ->assertJsonPath('payment_mode', 'cash_on_delivery')
        ->assertJsonPath('total', 48.5);
});

test('COD accepts an order exactly at the cap and rejects one rupee over it', function () {
    $category = Category::create([
        'name' => 'COD cap meals',
        'description' => 'Cap checks',
        'status' => true,
    ]);
    $atCapMenu = Menu::create([
        'category_id' => $category->id,
        'name' => 'At cap meal',
        'price' => 960,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    $overCapMenu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Over cap meal',
        'price' => 961,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    StoreSetting::create([
        'cod_enabled' => true,
        'cod_max_order_amount' => '1000.00',
    ]);
    $payload = [
        'customer_name' => 'COD Cap Customer',
        'delivery_address' => '1 Main Road',
        'payment_mode' => 'cash_on_delivery',
        'items' => [['menu_id' => $atCapMenu->id, 'quantity' => 1]],
    ];

    $this->withHeaders([
        'Idempotency-Key' => '3d9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', $payload)
        ->assertCreated()
        ->assertJsonPath('total', 1000)
        ->assertJsonPath('payment_mode', 'cash_on_delivery');

    $payload['items'][0]['menu_id'] = $overCapMenu->id;
    $this->withHeaders([
        'Idempotency-Key' => '4d9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', $payload)
        ->assertStatus(400)
        ->assertJsonPath('code', 'COD_MAX_AMOUNT_EXCEEDED')
        ->assertJsonPath('error.code', 'COD_MAX_AMOUNT_EXCEEDED');

    expect(Order::query()->count())->toBe(1);
});

test('server rejects COD orders when COD is disabled', function () {
    $category = Category::create([
        'name' => 'COD disabled meals',
        'description' => 'Disabled COD check',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'COD disabled meal',
        'price' => 100,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    StoreSetting::create([
        'cod_enabled' => false,
        'cod_max_order_amount' => '1000.00',
    ]);

    $this->withHeaders([
        'Idempotency-Key' => '5d9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', [
        'customer_name' => 'COD Disabled Customer',
        'delivery_address' => '2 Main Road',
        'payment_mode' => 'cash_on_delivery',
        'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
    ])->assertStatus(400)
        ->assertJsonPath('code', 'COD_DISABLED')
        ->assertJsonPath('error.code', 'COD_DISABLED');

    expect(Order::query()->count())->toBe(0);
});

test('server rejects zero and negative grand-total orders', function () {
    $category = Category::create([
        'name' => 'Invalid total meals',
        'description' => 'Invalid total checks',
        'status' => true,
    ]);
    $zeroTotalMenu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Zero total meal',
        'price' => -40,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    $negativeTotalMenu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Negative total meal',
        'price' => -41,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);

    foreach ([$zeroTotalMenu, $negativeTotalMenu] as $index => $menu) {
        $this->withHeaders([
            'Idempotency-Key' => $index === 0
                ? '6d9deaa2-2498-4be9-8c48-3c83c9117840'
                : '7d9deaa2-2498-4be9-8c48-3c83c9117840',
        ])->postJson('/api/orders', [
            'customer_name' => 'Invalid Total Customer',
            'delivery_address' => '3 Main Road',
            'payment_mode' => 'cash_on_delivery',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertStatus(400)
            ->assertJsonPath('code', 'INVALID_ORDER_TOTAL');
    }

    expect(Order::query()->count())->toBe(0);
});

test('UPI orders use catalog prices, include delivery, and are idempotent', function () {
    $category = Category::create([
        'name' => 'Meals',
        'description' => 'Fresh meals',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Configured Meal',
        'price' => 100,
        'customizations' => [[
            'id' => 'bread',
            'label_en' => 'Bread',
            'options' => [
                ['id' => 'paratha', 'label_en' => 'Paratha', 'price' => 5],
            ],
        ]],
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    $menu->itemVariants()->create([
        'code' => 'large',
        'name_en' => 'Large',
        'price' => 20,
        'price_type' => 'adjustment',
    ]);
    $menu->itemAddons()->create([
        'code' => 'extra-sauce',
        'name_en' => 'Extra sauce',
        'price' => 10,
    ]);
    StoreSetting::create([
        'merchant_upi_id' => 'merchant@bank',
        'merchant_payee_name' => 'MSP Products',
        'upi_enabled' => true,
    ]);
    $idempotencyKey = '7d9deaa2-2498-4be9-8c48-3c83c9117840';
    $payload = [
        'customer_name' => 'UPI Customer',
        'delivery_address' => '15 Main Road',
        'payment_mode' => 'upi',
        'total' => 0.01,
        'items' => [[
            'menu_id' => $menu->id,
            'quantity' => 2,
            'price' => 0,
            'variant_id' => 'large',
            'add_on_ids' => ['extra-sauce'],
            'customizations' => [
                ['id' => 'bread', 'option_id' => 'paratha'],
            ],
        ]],
    ];

    $response = $this->withHeaders(['Idempotency-Key' => $idempotencyKey])
        ->postJson('/api/orders', $payload);

    $response->assertCreated()
        ->assertJsonPath('status', 'pending_payment_verification')
        ->assertJsonPath('payment_status', 'awaiting_verification')
        ->assertJsonPath('upi_id', 'merchant@bank')
        ->assertJsonPath('upi_payee_name', 'MSP Products')
        ->assertJsonPath('items.0.price', 135)
        ->assertJsonPath('delivery_fee', 40)
        ->assertJsonPath('total', 310)
        ->assertJsonPath(
            'upi_payment_uri',
            'upi://pay?pa=merchant%40bank&pn=MSP%20Products&am=310.00&cu=INR&tr=1&tn=MSPOrder'
        );

    $this->withHeaders(['Idempotency-Key' => $idempotencyKey])
        ->postJson('/api/orders', $payload)
        ->assertOk()
        ->assertJsonPath('id', $response->json('id'));

    $payload['delivery_address'] = 'Different address';
    $this->withHeaders(['Idempotency-Key' => $idempotencyKey])
        ->postJson('/api/orders', $payload)
        ->assertStatus(409);

    expect(Order::query()->count())->toBe(1);
});

test('a customer can claim a UPI payment and an admin verifies it with an audit record', function () {
    $category = Category::create([
        'name' => 'Meals',
        'description' => 'Fresh meals',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'UPI Meal',
        'price' => 100,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    StoreSetting::create([
        'merchant_upi_id' => 'merchant@bank',
        'merchant_payee_name' => 'MSP Products',
        'upi_enabled' => true,
    ]);
    config(['mail.order_receipts_enabled' => true]);
    Queue::fake();

    $orderResponse = $this->withHeaders([
        'Idempotency-Key' => '8d9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', [
        'customer_name' => 'UPI Customer',
        'customer_email' => 'upi-customer@example.com',
        'delivery_address' => '15 Main Road',
        'payment_mode' => 'upi',
        'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
    ])->assertCreated();

    $orderId = $orderResponse->json('id');
    $token = $orderResponse->json('payment_confirmation_token');
    Queue::assertNothingPushed();
    $this->postJson("/api/orders/{$orderId}/upi-claim", [
        'payment_confirmation_token' => $token,
        'utr' => '123456789012',
    ])->assertOk()
        ->assertJsonPath('payment_status', 'awaiting_verification')
        ->assertJsonPath('utr', '123456789012');

    $admin = Admin::create([
        'name' => 'Payment Admin',
        'email' => 'upi-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);
    $this->withSession(['admin_id' => $admin->id])
        ->postJson("/admin/orders/{$orderId}/upi/verify")
        ->assertOk()
        ->assertJsonPath('status', 'confirmed')
        ->assertJsonPath('payment_status', 'verified');
    Queue::assertPushedOn('emails', SendOrderReceiptEmail::class);

    $order = Order::findOrFail($orderId);
    expect($order->payment_status)->toBe('verified')
        ->and($order->status)->toBe('confirmed')
        ->and($order->payment_verified_by_admin_id)->toBe($admin->id)
        ->and(OrderPaymentAudit::query()->where('order_id', $orderId)->count())->toBe(2)
        ->and(OrderPaymentAudit::query()->where('event', 'verified')->value('admin_id'))->toBe($admin->id);
});

test('UPI payment claims accept an omitted UTR but reject invalid references', function () {
    $category = Category::create([
        'name' => 'Meals',
        'description' => 'Fresh meals',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'UPI Meal',
        'price' => 100,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    StoreSetting::create([
        'merchant_upi_id' => 'merchant@bank',
        'merchant_payee_name' => 'MSP Products',
        'upi_enabled' => true,
    ]);
    $order = $this->withHeaders([
        'Idempotency-Key' => '9d9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', [
        'customer_name' => 'UPI Customer',
        'delivery_address' => '15 Main Road',
        'payment_mode' => 'upi',
        'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
    ])->assertCreated();

    $claim = [
        'payment_confirmation_token' => $order->json('payment_confirmation_token'),
    ];
    $this->postJson('/api/orders/'.$order->json('id').'/upi-claim', $claim + ['utr' => '123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('utr');

    $this->postJson('/api/orders/'.$order->json('id').'/upi-claim', $claim)
        ->assertOk()
        ->assertJsonPath('utr', null);
});

test('UPI payment is rejected until the merchant has enabled and configured it', function () {
    $category = Category::create([
        'name' => 'Meals',
        'description' => 'Fresh meals',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'UPI Meal',
        'price' => 100,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);

    $this->withHeaders([
        'Idempotency-Key' => 'aa9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', [
        'customer_name' => 'UPI Customer',
        'delivery_address' => '15 Main Road',
        'payment_mode' => 'upi',
        'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('payment_mode');

    expect(Order::query()->count())->toBe(0);
});

test('customer can see the current delivery status', function () {
    $order = Order::create([
        'customer_name' => 'Status Customer',
        'delivery_address' => '123 Status Street',
        'status' => 'out_for_delivery',
        'total' => 12.50,
    ]);

    $response = $this->getJson('/api/orders/'.$order->id);

    $response->assertOk()
        ->assertJsonPath('status', 'out_for_delivery')
        ->assertJsonPath('payment_mode', 'cash_on_delivery')
        ->assertJsonPath('status_label', 'Out for delivery');
});

test('order receipt email is queued and GST rates are snapshotted without exposing the email', function () {
    $category = Category::create([
        'name' => 'Meals',
        'description' => 'Fresh meals',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'GST Meal',
        'price' => 118,
        'gst_applicable' => true,
        'gst_rate' => 18,
        'description' => 'Meal with included GST',
        'is_available' => true,
        'is_visible' => true,
    ]);
    config(['mail.order_receipts_enabled' => true]);
    Queue::fake();

    $response = $this->withHeaders([
        'Idempotency-Key' => 'ad9deaa2-2498-4be9-8c48-3c83c9117840',
    ])->postJson('/api/orders', [
        'customer_name' => 'Receipt Customer',
        'customer_email' => 'receipt@example.com',
        'delivery_address' => '123 Main Street',
        'items' => [
            ['menu_id' => $menu->id, 'quantity' => 1],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonMissingPath('customer_email')
        ->assertJsonPath('items.0.gst_applicable', true)
        ->assertJsonPath('items.0.gst_rate', 18)
        ->assertJsonPath('gst_breakdown.0.tax_amount', 18);

    expect(Order::query()->first()->customer_email)->toBe('receipt@example.com')
        ->and(Order::query()->first()->items()->first()->gst_rate)->toBe('18.00');

    Queue::assertPushedOn('emails', SendOrderReceiptEmail::class);
    expect((new OrderReceipt(Order::query()->firstOrFail()))->render())
        ->toContain('Cash to Collect: ₹158.00');
});
