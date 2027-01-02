<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createKitchenAdmin(string $role = Admin::ROLE_KITCHEN_STAFF): Admin
{
    return Admin::create([
        'name' => 'Tablet Staff',
        'email' => uniqid('kitchen-', true).'@example.com',
        'password' => bcrypt('TabletPass!234'),
        'role' => $role,
    ]);
}

/**
 * @return array<string, mixed>
 */
function kitchenSnapshot(string $stream): array
{
    preg_match('/^data: (.+)$/m', $stream, $matches);

    expect($matches)->toHaveKey(1);

    return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
}

test('kitchen staff login goes to the kitchen dashboard', function () {
    $admin = createKitchenAdmin();

    $this->from('/admin/login')->post('/admin/login', [
        'email' => $admin->email,
        'password' => 'TabletPass!234',
    ])->assertRedirect('/admin/kitchen');

    expect(session('admin_id'))->toBe($admin->id)
        ->and(session('admin_role'))->toBe(Admin::ROLE_KITCHEN_STAFF);
});

test('kitchen staff can view the live dashboard and receive an order snapshot', function () {
    $admin = createKitchenAdmin();
    $this->withSession(['admin_id' => $admin->id]);
    $order = Order::create([
        'customer_name' => 'Kitchen Customer',
        'customer_email' => 'private@example.com',
        'delivery_address' => '12 Kitchen Road',
        'status' => 'pending',
        'total' => 275,
    ]);

    $response = $this->get('/admin/kitchen')
        ->assertOk()
        ->assertSee('New Orders')
        ->assertSee('Preparing')
        ->assertSee('Out for Delivery')
        ->assertSee('Completed / Cancelled')
        ->assertSee('Enable sound alerts')
        ->assertSee('Keep screen awake')
        ->assertSee('Print KOT')
        ->assertSee('Cash to Collect')
        ->assertSee("printType === 'kot'", false)
        ->assertSee('size: 80mm auto', false)
        ->assertSee('size: 58mm auto', false)
        ->assertSee('Kitchen Order Ticket preview')
        ->assertSee('kot-ticket-token', false)
        ->assertSee('kot-ticket-bengali', false)
        ->assertSee('kot-roll-width', false)
        ->assertSee('data-kot-print-count', false)
        ->assertSee("localStorage.getItem('msp-kot-print-counts')", false)
        ->assertSee('body[data-print-type="kot"] > :not(#kot-modal-backdrop)', false)
        ->assertDontSee('body[data-print-type="kot"] .customer-contact', false)
        ->assertDontSee('body[data-print-type="kot"] .delivery-address', false);

    $response->assertSee('msp-admin-theme', false)
        ->assertSee('data-theme', false)
        ->assertSee('msp-theme-switcher', false);

    $response = $this->get('/admin/kitchen/orders/stream');
    $response->assertOk()
        ->assertHeader('Content-Type', 'text/event-stream; charset=UTF-8');

    $stream = $response->streamedContent();
    expect($stream)->toContain('event: orders.snapshot')
        ->and($stream)->toContain('"id":'.$order->id)
        ->and($stream)->toContain('"new_order_count":1')
        ->and($stream)->toContain('Kitchen Customer')
        ->and($stream)->not->toContain('private@example.com');
});

test('count-only kitchen snapshots return the reactive count without order details', function () {
    $admin = createKitchenAdmin(Admin::ROLE_OWNER);
    $this->withSession(['admin_id' => $admin->id]);
    Order::create([
        'customer_name' => 'Incoming Order',
        'delivery_address' => '1 Market Road',
        'status' => 'pending',
        'total' => 100,
    ]);

    $snapshot = kitchenSnapshot($this->get('/admin/kitchen/orders/stream?count_only=1')->streamedContent());

    expect($snapshot['new_order_count'])->toBe(1)
        ->and($snapshot['orders'])->toBeEmpty()
        ->and($snapshot['new_order_ids'])->toBe([]);
});

test('kitchen order details preserve English and Bengali menu names', function () {
    $admin = createKitchenAdmin(Admin::ROLE_OWNER);
    $this->withSession(['admin_id' => $admin->id]);
    $category = Category::create([
        'name' => 'Main course',
        'description' => 'Meals',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Chicken Curry',
        'name_en' => 'Chicken Curry',
        'name_bn' => 'চিকেন কারি',
        'price' => 180,
        'is_available' => true,
        'is_active' => true,
        'is_visible' => true,
    ]);
    $order = Order::create([
        'customer_name' => 'Bilingual Menu Customer',
        'delivery_address' => '1 Market Road',
        'status' => 'pending',
        'total' => 180,
    ]);
    OrderItem::create([
        'order_id' => $order->id,
        'menu_id' => $menu->id,
        'quantity' => 1,
        'price' => 180,
        'total' => 180,
    ]);

    $snapshot = kitchenSnapshot($this->get('/admin/kitchen/orders/stream')->streamedContent());

    expect($snapshot['orders'][0]['items'][0]['name'])->toBe('Chicken Curry')
        ->and($snapshot['orders'][0]['items'][0]['name_bn'])->toBe('চিকেন কারি');
});

test('kitchen snapshots search and paginate orders while preserving global new counts', function () {
    $admin = createKitchenAdmin(Admin::ROLE_OWNER);
    $this->withSession(['admin_id' => $admin->id]);
    $orders = collect(range(1, 12))->map(fn (int $number): Order => Order::create([
        'customer_name' => 'Kitchen Search Result '.$number,
        'delivery_address' => '1 Market Road',
        'status' => 'pending',
        'total' => 100,
    ]));

    $snapshot = kitchenSnapshot($this->get(
        '/admin/kitchen/orders/stream?tab=all&search=Kitchen%20Search%20Result&sort=oldest&per_page=10&page=2'
    )->streamedContent());

    expect($snapshot['new_order_count'])->toBe(12)
        ->and($snapshot['pagination']['current_page'])->toBe(2)
        ->and($snapshot['pagination']['total'])->toBe(12)
        ->and($snapshot['orders'])->toHaveCount(2)
        ->and($snapshot['orders'][0]['id'])->toBe($orders[10]->id)
        ->and($snapshot['orders'][1]['id'])->toBe($orders[11]->id);
});

test('order CSV export includes owner reporting data and sanitizes spreadsheet formulas', function () {
    $admin = createKitchenAdmin(Admin::ROLE_OWNER);
    $this->withSession(['admin_id' => $admin->id]);
    Order::create([
        'customer_name' => '=2+2',
        'customer_email' => 'owner-visible@example.com',
        'delivery_address' => '1 Market Road',
        'status' => 'pending',
        'payment_mode' => 'upi',
        'payment_status' => 'awaiting_verification',
        'utr' => '123456789012',
        'total' => 100,
    ]);

    $response = $this->get('/admin/kitchen/orders/export?tab=all')->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('customer_email')
        ->and($csv)->toContain('owner-visible@example.com')
        ->and($csv)->toContain('123456789012')
        ->and($csv)->toContain("'=2+2");
});

test('kitchen staff order CSV export does not expose owner-only customer or UPI references', function () {
    $admin = createKitchenAdmin();
    $this->withSession(['admin_id' => $admin->id]);
    Order::create([
        'customer_name' => 'Staff Export Customer',
        'customer_email' => 'private-export@example.com',
        'delivery_address' => '1 Market Road',
        'status' => 'pending_payment_verification',
        'payment_mode' => 'upi',
        'payment_status' => 'awaiting_verification',
        'utr' => '987654321098',
        'total' => 100,
    ]);

    $csv = $this->get('/admin/kitchen/orders/export?tab=all')->streamedContent();

    expect($csv)->toContain('customer_email')
        ->and($csv)->not->toContain('private-export@example.com')
        ->and($csv)->not->toContain('987654321098');
});

test('owner dashboard kitchen card points to the shared kitchen route', function () {
    $admin = createKitchenAdmin(Admin::ROLE_OWNER);
    $this->withSession(['admin_id' => $admin->id]);

    $response = $this->get('/admin/dashboard');

    $response
        ->assertOk()
        ->assertSee('Kitchen & Counter')
        ->assertSee('OPERATIONS')
        ->assertSee('Track live kitchen prep, counter orders, and fulfillment status updates in one place.')
        ->assertSee('Open kitchen')
        ->assertSee('href="'.route('admin.kitchen').'"', false);

    expect(substr_count($response->getContent(), 'col-md-6 col-xl-4'))->toBe(3)
        ->and($response->getContent())->not->toContain('Customer orders')
        ->and($response->getContent())->not->toContain('View customer orders')
        ->and($response->getContent())->toContain('--bg-sidebar: #a90c20')
        ->and($response->getContent())->toContain('--accent-hover: #8b091a')
        ->and($response->getContent())->toContain('--text-primary: #ecfdf5')
        ->and($response->getContent())->toContain('kitchen-new-order-count')
        ->and($response->getContent())->toContain('orders.snapshot');
});

test('kitchen staff cannot open owner-only settings', function () {
    $admin = createKitchenAdmin();
    $this->withSession(['admin_id' => $admin->id])
        ->get('/admin/settings')
        ->assertForbidden();

    $this->get('/admin/orders')
        ->assertRedirect(route('admin.kitchen', ['tab' => 'all']));

    $this->getJson('/api/admin/customers')
        ->assertForbidden();
});

test('admins with an unsupported role cannot sign in', function () {
    $admin = createKitchenAdmin('unrecognized');

    $this->from('/admin/login')->post('/admin/login', [
        'email' => $admin->email,
        'password' => 'TabletPass!234',
    ])->assertRedirect('/admin/login')
        ->assertSessionHas('error', 'Invalid email or password.');

    expect(session('admin_id'))->toBeNull();
});

test('kitchen staff can advance an order from the tablet controls', function () {
    $admin = createKitchenAdmin();
    $this->withSession(['admin_id' => $admin->id]);
    $order = Order::create([
        'customer_name' => 'Kitchen Action Customer',
        'delivery_address' => 'Kitchen Road',
        'status' => 'pending',
        'total' => 275,
    ]);

    $this->postJson('/admin/orders/'.$order->id.'/status', [
        'status' => 'preparing',
        'preparation_time' => 20,
    ])->assertOk()
        ->assertJsonPath('status', 'preparing')
        ->assertJsonPath('preparation_time', 20);

    expect($order->fresh()->status)->toBe('preparing')
        ->and((int) $order->fresh()->preparation_time)->toBe(20);
});

test('tablet controls cannot advance an unverified UPI order', function () {
    $admin = createKitchenAdmin();
    $this->withSession(['admin_id' => $admin->id]);
    $order = Order::create([
        'customer_name' => 'Payment Pending Customer',
        'delivery_address' => 'Kitchen Road',
        'status' => 'pending_payment_verification',
        'payment_mode' => 'upi',
        'payment_status' => 'awaiting_verification',
        'total' => 275,
    ]);

    $this->postJson('/admin/orders/'.$order->id.'/status', [
        'status' => 'preparing',
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Verify the UPI payment before moving this order into preparation or delivery.');

    expect($order->fresh()->status)->toBe('pending_payment_verification');
});
