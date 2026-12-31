<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class CartApiController extends Controller
{
    public function add(Request $request)
    {
        $request->validate([
            'menu_id' => 'required|exists:menu_items,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $menu = Menu::findOrFail($request->menu_id);

        $cart = session()->get('cart', []);

        if (isset($cart[$menu->id])) {
            $cart[$menu->id]['quantity'] += $request->quantity;
        } else {
            $cart[$menu->id] = [
                'menu_id' => $menu->id,
                'name' => $menu->name,
                'price' => (float) $menu->price,
                'quantity' => $request->quantity,
            ];
        }

        session()->put('cart', $cart);

        $items = array_values($cart);
        $total = collect($items)->sum(fn ($item) => (float) $item['price'] * (int) $item['quantity']);

        return response()->json([
            'items' => $items,
            'total' => (float) round($total, 2),
        ]);
    }

    public function index()
    {
        $cart = session()->get('cart', []);
        $items = array_values($cart);
        $total = collect($items)->sum(fn ($item) => (float) $item['price'] * (int) $item['quantity']);

        return response()->json([
            'items' => $items,
            'total' => (float) round($total, 2),
        ]);
    }

    public function remove(Request $request)
    {
        $request->validate([
            'menu_id' => 'required|exists:menu_items,id',
        ]);

        $cart = session()->get('cart', []);
        unset($cart[$request->menu_id]);
        session()->put('cart', $cart);

        $items = array_values($cart);

        return response()->json([
            'message' => 'Item removed from cart.',
            'items' => $items,
            'total' => (float) round(collect($items)->sum(fn ($item) => (float) $item['price'] * (int) $item['quantity']), 2),
        ]);
    }

    public function clear()
    {
        session()->forget('cart');

        return response()->json([
            'message' => 'Cart cleared.',
            'items' => [],
            'total' => 0,
        ]);
    }
}
