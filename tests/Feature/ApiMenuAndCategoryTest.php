<?php

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('api can return categories', function () {
    Category::create([
        'name' => 'Pizza',
        'description' => 'Italian classics',
        'status' => true,
    ]);

    $response = $this->getJson('/api/categories');

    $response->assertOk()
        ->assertJsonPath('0.name', 'Pizza');
});

test('api can return menu items with category data', function () {
    $category = Category::create([
        'name' => 'Burgers',
        'description' => 'Grilled classics',
        'status' => true,
    ]);

    Menu::create([
        'category_id' => $category->id,
        'name' => 'Cheese Burger',
        'price' => 12.50,
        'description' => 'Beef burger with cheese',
        'preparation_time' => 15,
        'is_available' => true,
        'is_visible' => true,
        'image' => 'burger.jpg',
    ]);

    $response = $this->getJson('/api/menu');

    $response->assertOk()
        ->assertJsonPath('0.name', 'Cheese Burger')
        ->assertJsonPath('0.category.name', 'Burgers');
});
