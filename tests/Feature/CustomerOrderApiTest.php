<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

    $response = $this->postJson('/api/orders', [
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
        ->assertJsonPath('total', 8.5);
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
