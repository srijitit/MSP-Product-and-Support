<?php

use App\Models\Menu;
use Database\Seeders\RestaurantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('restaurant menu seed images exist on disk', function () {
    $this->seed(RestaurantSeeder::class);

    $menus = Menu::query()->get();

    expect($menus)->toHaveCount(10);

    foreach ($menus as $menu) {
        expect(is_file(public_path('uploads/menu/'.$menu->image)))->toBeTrue();
    }
});
