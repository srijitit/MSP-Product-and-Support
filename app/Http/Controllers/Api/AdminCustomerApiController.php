<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;

class AdminCustomerApiController extends Controller
{
    public function index()
    {
        $customers = User::select(['id', 'name', 'email', 'phone', 'address', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($customers);
    }

    public function show(User $customer)
    {
        $orders = Order::with('items.menu')
            ->where('customer_name', $customer->name)
            ->orWhere('delivery_address', $customer->address)
            ->latest()
            ->get();

        return response()->json([
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'created_at' => $customer->created_at,
            ],
            'orders' => $orders,
        ]);
    }
}
