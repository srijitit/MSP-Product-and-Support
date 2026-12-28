<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menus = Menu::query()->limit(5)->get();

        if ($menus->isEmpty()) {
            return;
        }

        $orders = [
            [
                'customer_name' => 'Nimal Perera',
                'phone' => '0771234567',
                'delivery_address' => '12 Flower Road, Colombo',
                'notes' => 'Add extra sauce',
                'status' => 'pending',
                'items' => [
                    ['menu_id' => $menus[0]->id, 'quantity' => 2],
                    ['menu_id' => $menus[1]->id, 'quantity' => 1],
                ],
            ],
            [
                'customer_name' => 'Saman Silva',
                'phone' => '0719876543',
                'delivery_address' => '45 Galle Road, Mount Lavinia',
                'notes' => 'Please call before delivery',
                'status' => 'pending',
                'items' => [
                    ['menu_id' => $menus[2]->id, 'quantity' => 1],
                    ['menu_id' => $menus[3]->id, 'quantity' => 2],
                ],
            ],
            [
                'customer_name' => 'Chamara Jayasuriya',
                'phone' => '0765554433',
                'delivery_address' => '88 Kandy Road, Kurunegala',
                'notes' => 'No onions',
                'status' => 'completed',
                'items' => [
                    ['menu_id' => $menus[4]->id, 'quantity' => 3],
                ],
            ],
        ];

        foreach ($orders as $orderData) {
            $order = Order::create([
                'customer_name' => $orderData['customer_name'],
                'phone' => $orderData['phone'],
                'delivery_address' => $orderData['delivery_address'],
                'notes' => $orderData['notes'],
                'status' => $orderData['status'],
                'total' => 0,
            ]);

            $total = 0;

            foreach ($orderData['items'] as $itemData) {
                $menu = Menu::findOrFail($itemData['menu_id']);
                $quantity = (int) $itemData['quantity'];
                $lineTotal = (float) $menu->price * $quantity;
                $total += $lineTotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $menu->id,
                    'quantity' => $quantity,
                    'price' => (float) $menu->price,
                    'total' => $lineTotal,
                ]);
            }

            $order->update(['total' => $total]);
        }
    }
}
