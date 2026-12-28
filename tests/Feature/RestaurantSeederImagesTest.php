<?php

use App\Models\Menu;
use Database\Seeders\RestaurantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('restaurant seed creates the bilingual MSP catalog', function () {
    $this->seed(RestaurantSeeder::class);

    $menus = Menu::query()->get();

    expect($menus)->toHaveCount(66);
    expect($menus->where('dietary_type', 'veg')->count())->toBe(36);
    expect($menus->where('dietary_type', 'non_veg')->count())->toBe(30);
    expect($menus->where('serving_size', 'family_pack')->count())->toBe(9);
    expect($menus->every(fn (Menu $menu) => filled($menu->name_en) && filled($menu->name_bn)))->toBeTrue();
});
