<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function showLogin()
    {
        return view('admin.login', [
            'brandSettings' => StoreSetting::current(),
        ]);
    }

    public function login(Request $request)
    {
        $admin = Admin::where('email', $request->email)->first();

        if ($admin && Hash::check($request->password, $admin->password)) {
            session(['admin_id' => $admin->id]);

            return redirect('/admin/dashboard');
        }

        return back()->with('error', 'Invalid email or password.');
    }

    public function dashboard()
    {
        return view('admin.dashboard', [
            'brandSettings' => StoreSetting::current(),
        ]);
    }

    public function logout()
    {
        session()->forget('admin_id');

        return redirect()->route('admin.login');
    }

    public function orders(Request $request)
    {
        $sort = $request->input('sort', 'newest');

        $query = Order::with('items.menu');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($sort === 'oldest') {
            $query->oldest();
        } else {
            $query->latest();
        }

        $orders = $query->get();

        return view('admin.orders', [
            'orders' => $orders,
            'sort' => $sort,
            'brandSettings' => StoreSetting::current(),
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
            'preparation_time' => 'nullable|integer|min:1|max:180',
        ]);

        $data = [
            'status' => $request->status,
        ];

        if ($request->filled('preparation_time')) {
            $data['preparation_time'] = (int) $request->preparation_time;
        }

        if ($request->status === 'pending') {
            $data['preparation_time'] = null;
        }

        $order->update($data);

        return redirect()->route('admin.orders')->with('success', 'Order status updated successfully.');
    }

    public function settings()
    {
        if (! session()->has('admin_id')) {
            return redirect()->route('admin.login');
        }

        return view('admin.settings', [
            'brandSettings' => StoreSetting::current(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        if (! session()->has('admin_id')) {
            return redirect()->route('admin.login');
        }

        $validated = $request->validate([
            'tagline' => ['nullable', 'string', 'max:160'],
            'banner_image_url' => ['nullable', 'string', 'max:2048'],
            'active_announcement_text' => ['nullable', 'string', 'max:500'],
            'banner_image' => [
                'nullable',
                'file',
                'mimetypes:image/svg+xml,image/webp',
                'max:2048',
            ],
        ]);

        $bannerImageUrl = $validated['banner_image_url'] ?: config('brand.assets.banner');

        if ($request->hasFile('banner_image')) {
            $file = $request->file('banner_image');
            $extension = $file->getMimeType() === 'image/svg+xml' ? 'svg' : 'webp';
            $path = Storage::disk('public')->putFileAs(
                'branding',
                $file,
                Str::uuid()->toString().'.'.$extension
            );

            if (! $path) {
                return back()->withErrors(['banner_image' => 'The banner image could not be uploaded.']);
            }

            $bannerImageUrl = '/storage/'.$path;
        }

        $setting = StoreSetting::query()->firstOrNew(['id' => 1]);
        $setting->fill([
            'tagline' => $validated['tagline'] ?: config('brand.tagline'),
            'banner_image_url' => $bannerImageUrl,
            'active_announcement_text' => $validated['active_announcement_text'] ?: '',
        ]);
        $setting->save();

        Cache::forget(StoreSetting::PUBLIC_CACHE_KEY);

        return redirect()->route('admin.settings')->with('success', 'Brand settings updated successfully.');
    }
}
