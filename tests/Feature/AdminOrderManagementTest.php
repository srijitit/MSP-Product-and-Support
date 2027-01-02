<?php

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderStatusLog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('legacy orders URL redirects to the all-orders kitchen view with its status filter', function () {
    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'orderadmin@example.com',
        'password' => bcrypt('admin123'),
    ]);

    session(['admin_id' => $admin->id]);

    $this->get('/admin/orders?status=pending')
        ->assertRedirect(route('admin.kitchen', ['status' => 'pending', 'tab' => 'all']));
});

test('admin can update order status', function () {
    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'orderadmin2@example.com',
        'password' => bcrypt('admin123'),
    ]);

    session(['admin_id' => $admin->id]);

    $order = Order::create([
        'customer_name' => 'Update Customer',
        'delivery_address' => 'No 3, Main Road',
        'phone' => '0773333333',
        'status' => 'pending',
        'total' => 200,
    ]);

    $response = $this->from('/admin/kitchen')->post('/admin/orders/'.$order->id.'/status', [
        'status' => 'completed',
    ]);

    $response->assertRedirect('/admin/kitchen');
    expect($order->fresh()->status)->toBe('completed');
});

test('admin can confirm an order with a preparation time', function () {
    $admin = Admin::create([
        'name' => 'Confirm Admin',
        'email' => 'confirmadmin@example.com',
        'password' => bcrypt('admin123'),
    ]);

    session(['admin_id' => $admin->id]);

    $order = Order::create([
        'customer_name' => 'Confirmation Customer',
        'delivery_address' => 'No 4, Main Road',
        'phone' => '0774444444',
        'status' => 'pending',
        'total' => 350,
    ]);

    $response = $this->from('/admin/kitchen')->post('/admin/orders/'.$order->id.'/status', [
        'status' => 'confirmed',
        'preparation_time' => 25,
    ]);

    $response->assertRedirect('/admin/kitchen');
    expect($order->fresh()->status)->toBe('confirmed');
    expect((int) $order->fresh()->preparation_time)->toBe(25);
});

test('admin can update an order through delivery statuses', function () {
    $admin = Admin::create([
        'name' => 'Delivery Admin',
        'email' => 'deliveryadmin@example.com',
        'password' => bcrypt('admin123'),
    ]);

    session(['admin_id' => $admin->id]);

    $order = Order::create([
        'customer_name' => 'Delivery Customer',
        'delivery_address' => 'No 5, Main Road',
        'status' => 'preparing',
        'total' => 400,
    ]);

    $response = $this->from('/admin/kitchen')->post('/admin/orders/'.$order->id.'/status', [
        'status' => 'out_for_delivery',
    ]);

    $response->assertRedirect('/admin/kitchen');
    expect($order->fresh()->status)->toBe('out_for_delivery');
});

test('admin cannot advance an unverified UPI order through the ordinary status form', function () {
    $admin = Admin::create([
        'name' => 'UPI Status Admin',
        'email' => 'upi-status-admin@example.com',
        'password' => bcrypt('admin123'),
    ]);
    session(['admin_id' => $admin->id]);

    $order = Order::create([
        'customer_name' => 'UPI Pending Customer',
        'delivery_address' => 'No 6, Main Road',
        'status' => 'pending_payment_verification',
        'payment_mode' => 'upi',
        'payment_status' => 'awaiting_verification',
        'total' => 100,
    ]);

    $this->from('/admin/kitchen')
        ->post('/admin/orders/'.$order->id.'/status', ['status' => 'preparing'])
        ->assertRedirect('/admin/kitchen')
        ->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe('pending_payment_verification');
});

test('kitchen stream includes pending UPI payment details for owners', function () {
    $admin = Admin::create([
        'name' => 'UPI Review Admin',
        'email' => 'upi-review-admin@example.com',
        'password' => bcrypt('admin123'),
    ]);
    session(['admin_id' => $admin->id]);

    $order = Order::create([
        'customer_name' => 'UPI Review Customer',
        'delivery_address' => 'No 7, Main Road',
        'status' => 'pending_payment_verification',
        'payment_mode' => 'upi',
        'payment_status' => 'awaiting_verification',
        'utr' => '123456789012',
        'total' => 140,
    ]);

    $stream = $this->get('/admin/kitchen/orders/stream')->streamedContent();

    expect($stream)->toContain('"payment_status":"awaiting_verification"')
        ->and($stream)->toContain('"utr":"123456789012"');
});

test('kitchen stream includes verified UPI payment timestamps', function () {
    $admin = Admin::create([
        'name' => 'UPI Verified Admin',
        'email' => 'upi-verified-admin@example.com',
        'password' => bcrypt('admin123'),
    ]);
    session(['admin_id' => $admin->id]);

    $paymentClaimedAt = now()->subMinutes(10);
    $paymentVerifiedAt = now()->subMinutes(5);

    Order::create([
        'customer_name' => 'UPI Verified Customer',
        'delivery_address' => 'No 8, Main Road',
        'status' => 'confirmed',
        'payment_mode' => 'upi',
        'payment_status' => 'verified',
        'payment_claimed_at' => $paymentClaimedAt,
        'payment_verified_at' => $paymentVerifiedAt,
        'payment_verified_by_admin_id' => $admin->id,
        'total' => 140,
    ]);

    $stream = $this->get('/admin/kitchen/orders/stream')->streamedContent();

    expect($stream)->toContain('"payment_claimed_at":"'.$paymentClaimedAt->toIso8601String().'"')
        ->and($stream)->toContain('"payment_verified_at":"'.$paymentVerifiedAt->toIso8601String().'"')
        ->and($stream)->toContain('"payment_verified_by":"UPI Verified Admin"');
});

test('rejecting an order requires a reason and logs the status action', function () {
    $admin = Admin::create([
        'name' => 'Reject Admin',
        'email' => 'reject-admin@example.com',
        'password' => bcrypt('admin123'),
    ]);
    session(['admin_id' => $admin->id]);

    $order = Order::create([
        'customer_name' => 'Reject Customer',
        'delivery_address' => 'No 9, Main Road',
        'status' => 'pending',
        'total' => 90,
    ]);

    $this->postJson('/admin/orders/'.$order->id.'/status', [
        'status' => 'cancelled',
        'expected_status_version' => 0,
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'A rejection reason is required.');

    $this->postJson('/admin/orders/'.$order->id.'/status', [
        'status' => 'cancelled',
        'rejection_reason' => 'Ingredient unavailable',
        'expected_status_version' => 0,
    ])->assertOk()
        ->assertJsonPath('status', 'cancelled')
        ->assertJsonPath('status_version', 1);

    expect($order->fresh()->rejection_reason)->toBe('Ingredient unavailable');
    $this->assertDatabaseHas('order_status_logs', [
        'order_id' => $order->id,
        'admin_id' => $admin->id,
        'action' => 'rejected',
        'to_status' => 'cancelled',
    ]);
});

test('order status updates use optimistic locking and reject stale versions', function () {
    $admin = Admin::create([
        'name' => 'Lock Admin',
        'email' => 'lock-admin@example.com',
        'password' => bcrypt('admin123'),
    ]);
    session(['admin_id' => $admin->id]);

    $order = Order::create([
        'customer_name' => 'Locked Customer',
        'delivery_address' => 'No 10, Main Road',
        'status' => 'pending',
        'total' => 110,
        'status_version' => 3,
    ]);

    $this->postJson('/admin/orders/'.$order->id.'/status', [
        'status' => 'preparing',
        'preparation_time' => 15,
        'expected_status_version' => 2,
    ])->assertStatus(409)
        ->assertJsonPath('message', 'This order changed while you were viewing it. Refresh and try again.');

    expect($order->fresh()->status)->toBe('pending')
        ->and((int) $order->fresh()->status_version)->toBe(3);

    $this->postJson('/admin/orders/'.$order->id.'/status', [
        'status' => 'preparing',
        'preparation_time' => 15,
        'expected_status_version' => 3,
    ])->assertOk()
        ->assertJsonPath('status', 'preparing')
        ->assertJsonPath('status_version', 4);

    expect(OrderStatusLog::where('order_id', $order->id)->count())->toBe(1);
});
