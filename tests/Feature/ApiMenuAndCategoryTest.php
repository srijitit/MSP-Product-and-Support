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
        'name_en' => 'Cheese Burger',
        'name_bn' => 'চিজ বার্গার',
        'price' => 12.50,
        'description' => 'Beef burger with cheese',
        'description_bn' => 'পনির দিয়ে বিফ বার্গার',
        'dietary_type' => 'non_veg',
        'gst_applicable' => false,
        'customizations' => [
            [
                'id' => 'cheese',
                'label_en' => 'Cheese',
                'label_bn' => 'পনির',
                'options' => [
                    ['id' => 'regular', 'label_en' => 'Regular', 'label_bn' => 'সাধারণ', 'price' => 0],
                ],
            ],
        ],
        'serving_size' => 'per_item',
        'serving_capacity' => null,
        'preparation_time' => 15,
        'is_available' => false,
        'is_visible' => true,
        'image' => 'burger.jpg',
    ]);

    $response = $this->getJson('/api/menu');

    $response->assertOk()
        ->assertJsonPath('0.name', 'Cheese Burger')
        ->assertJsonPath('0.name_en', 'Cheese Burger')
        ->assertJsonPath('0.name_bn', 'চিজ বার্গার')
        ->assertJsonPath('0.dietary_type', 'non_veg')
        ->assertJsonPath('0.is_available', false)
        ->assertJsonPath('0.gst_applicable', false)
        ->assertJsonPath('0.customizations.0.id', 'cheese')
        ->assertJsonPath('0.serving_size', 'per_item')
        ->assertJsonPath('0.category.name', 'Burgers');
});
