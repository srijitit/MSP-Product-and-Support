<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RestaurantSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Demo Customer',
                'phone' => '0771234567',
                'address' => '123 Main Street, Colombo',
                'password' => bcrypt('customer123'),
            ]
        );

        $categories = [
            ['name' => 'Burgers', 'description' => 'Grilled burgers and sandwiches.', 'status' => true],
            ['name' => 'Pizza', 'description' => 'Fresh oven-baked pizza.', 'status' => true],
            ['name' => 'Rice & Curry', 'description' => 'Authentic local meals.', 'status' => true],
            ['name' => 'Desserts', 'description' => 'Sweet treats and desserts.', 'status' => true],
            ['name' => 'Beverages', 'description' => 'Cold drinks and coffee.', 'status' => true],
        ];

        foreach ($categories as $categoryData) {
            $category = Category::firstOrCreate(
                ['name' => $categoryData['name']],
                [
                    'description' => $categoryData['description'],
                    'status' => $categoryData['status'],
                ]
            );

            $menuItems = match ($category->name) {
                'Burgers' => [
                    ['name' => 'Classic Chicken Burger', 'price' => 780, 'description' => 'Grilled chicken with lettuce and sauce.', 'preparation_time' => 12, 'image' => 'classic-chicken-burger.jpg'],
                    ['name' => 'Double Cheese Burger', 'price' => 980, 'description' => 'Double patty with cheddar and pickles.', 'preparation_time' => 15, 'image' => 'double-cheese-burger.jpg'],
                ],
                'Pizza' => [
                    ['name' => 'Margherita Pizza', 'price' => 1250, 'description' => 'Tomato sauce, mozzarella and basil.', 'preparation_time' => 18, 'image' => 'margherita-pizza.jpg'],
                    ['name' => 'Chicken Supreme Pizza', 'price' => 1550, 'description' => 'Loaded with chicken and vegetables.', 'preparation_time' => 20, 'image' => 'chicken-supreme-pizza.jpg'],
                ],
                'Rice & Curry' => [
                    ['name' => 'Chicken Rice & Curry', 'price' => 920, 'description' => 'Classic Sri Lankan chicken curry.', 'preparation_time' => 16, 'image' => 'chicken-rice-curry.jpg'],
                    ['name' => 'Fish Rice & Curry', 'price' => 990, 'description' => 'Fresh fish curry with rice.', 'preparation_time' => 16, 'image' => 'fish-rice-curry.jpg'],
                ],
                'Desserts' => [
                    ['name' => 'Chocolate Cake', 'price' => 420, 'description' => 'Rich chocolate dessert slice.', 'preparation_time' => 8, 'image' => 'chocolate-cake.jpg'],
                    ['name' => 'Watalappam', 'price' => 360, 'description' => 'Traditional sweet pudding.', 'preparation_time' => 7, 'image' => 'watalappam.jpg'],
                ],
                'Beverages' => [
                    ['name' => 'Fresh Lime Soda', 'price' => 260, 'description' => 'Refreshing citrus soft drink.', 'preparation_time' => 4, 'image' => 'fresh-lime-soda.jpg'],
                    ['name' => 'Iced Coffee', 'price' => 350, 'description' => 'Cold coffee with cream.', 'preparation_time' => 5, 'image' => 'iced-coffee.jpg'],
                ],
                default => [],
            };

            foreach ($menuItems as $item) {
                Menu::firstOrCreate(
                    ['category_id' => $category->id, 'name' => $item['name']],
                    [
                        'price' => $item['price'],
                        'description' => $item['description'],
                        'preparation_time' => $item['preparation_time'],
                        'is_available' => true,
                        'is_visible' => true,
                        'image' => $item['image'],
                    ]
                );
            }
        }
    }
}
