<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class OrderApiController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'delivery_address' => 'required|string',
            'notes' => 'nullable|string',
            'payment_mode' => 'nullable|in:cash_on_delivery',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $items = $request->items;

        $order = Order::create([
            'customer_name' => $request->customer_name,
            'phone' => $request->phone,
            'delivery_address' => $request->delivery_address,
            'notes' => $request->notes,
            'status' => 'pending',
            'total' => 0,
            'payment_mode' => $validated['payment_mode'] ?? 'cash_on_delivery',
        ]);

        $total = 0;

        foreach ($items as $item) {
            $menu = Menu::findOrFail($item['menu_id']);
            $quantity = (int) $item['quantity'];
            $price = (float) $menu->price;
            $lineTotal = $price * $quantity;
            $total += $lineTotal;

            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $menu->id,
                'quantity' => $quantity,
                'price' => $price,
                'total' => $lineTotal,
            ]);
        }

        $order->update(['total' => $total]);

        $order->load('items.menu');

        return response()->json([
            'id' => $order->id,
            'customer_name' => $order->customer_name,
            'phone' => $order->phone,
            'delivery_address' => $order->delivery_address,
            'notes' => $order->notes,
            'status' => $order->status,
            'payment_mode' => $order->payment_mode,
            'total' => round($order->total, 2),
            'items' => $order->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'menu_id' => $item->menu_id,
                    'name' => $item->menu?->name,
                    'quantity' => $item->quantity,
                    'price' => (float) $item->price,
                    'total' => (float) $item->total,
                ];
            }),
        ], 201);
    }

    public function index()
    {
        $orders = Order::with('items.menu')->latest()->get();

        return response()->json($orders);
    }

    public function show(Order $order)
    {
        $order->load('items.menu');

        return response()->json($order);
    }
}
