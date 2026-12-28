<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $images = [
        'Classic Chicken Burger' => ['burger1.jpg', 'classic-chicken-burger.jpg'],
        'Double Cheese Burger' => ['burger2.jpg', 'double-cheese-burger.jpg'],
        'Margherita Pizza' => ['pizza1.jpg', 'margherita-pizza.jpg'],
        'Chicken Supreme Pizza' => ['pizza2.jpg', 'chicken-supreme-pizza.jpg'],
        'Chicken Rice & Curry' => ['rice1.jpg', 'chicken-rice-curry.jpg'],
        'Fish Rice & Curry' => ['rice2.jpg', 'fish-rice-curry.jpg'],
        'Chocolate Cake' => ['dessert1.jpg', 'chocolate-cake.jpg'],
        'Watalappam' => ['dessert2.jpg', 'watalappam.jpg'],
        'Fresh Lime Soda' => ['drink1.jpg', 'fresh-lime-soda.jpg'],
        'Iced Coffee' => ['drink2.jpg', 'iced-coffee.jpg'],
    ];

    public function up(): void
    {
        foreach ($this->images as $name => [$oldImage, $newImage]) {
            DB::table('menus')
                ->where('name', $name)
                ->where('image', $oldImage)
                ->update(['image' => $newImage]);
        }
    }

    public function down(): void
    {
        foreach ($this->images as $name => [$oldImage, $newImage]) {
            DB::table('menus')
                ->where('name', $name)
                ->where('image', $newImage)
                ->update(['image' => $oldImage]);
        }
    }
};
