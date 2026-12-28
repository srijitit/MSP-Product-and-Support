<?php

use App\Models\Admin;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can filter orders by status', function () {
    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'orderadmin@example.com',
        'password' => bcrypt('admin123'),
    ]);

    session(['admin_id' => $admin->id]);

    Order::create([
        'customer_name' => 'Pending Customer',
        'delivery_address' => 'No 1, Main Road',
        'phone' => '0771111111',
        'status' => 'pending',
        'total' => 150,
    ]);

    Order::create([
        'customer_name' => 'Complete Customer',
        'delivery_address' => 'No 2, Main Road',
        'phone' => '0772222222',
        'status' => 'completed',
        'total' => 250,
    ]);

    $response = $this->get('/admin/orders?status=pending');

    $response->assertOk()
        ->assertSee('Pending Customer')
        ->assertDontSee('Complete Customer');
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

    $response = $this->from('/admin/orders')->post('/admin/orders/'.$order->id.'/status', [
        'status' => 'completed',
    ]);

    $response->assertRedirect('/admin/orders');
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

    $response = $this->from('/admin/orders')->post('/admin/orders/'.$order->id.'/status', [
        'status' => 'confirmed',
        'preparation_time' => 25,
    ]);

    $response->assertRedirect('/admin/orders');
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

    $response = $this->from('/admin/orders')->post('/admin/orders/'.$order->id.'/status', [
        'status' => 'out_for_delivery',
    ]);

    $response->assertRedirect('/admin/orders');
    expect($order->fresh()->status)->toBe('out_for_delivery');
});
