<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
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
            $request->session()->regenerate();
            $request->session()->put('admin_id', $admin->id);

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

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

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

        $validator = Validator::make($request->all(), [
            'tagline' => ['nullable', 'string', 'max:160'],
            'banner_image_url' => ['nullable', 'string', 'max:2048'],
            'active_announcement_text' => ['nullable', 'string', 'max:500'],
            'support_phone' => ['nullable', 'string', 'regex:/^\+91[6-9]\d{9}$/'],
            'display_phone' => ['nullable', 'string', 'max:24', 'regex:/^\+91(?:[ -]?[6-9])(?:[ -]?\d){9}$/'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            'whatsapp_support_greeting' => ['nullable', 'string', 'max:500'],
            'whatsapp_order_greeting' => ['nullable', 'string', 'max:500'],
            'banner_image' => [
                'nullable',
                'file',
                'mimetypes:image/svg+xml,image/webp',
                'max:2048',
            ],
        ]);
        $validator->after(function ($validator) use ($request): void {
            $supportPhone = $request->input('support_phone');
            $displayPhone = $request->input('display_phone');

            if (filled($supportPhone) !== filled($displayPhone)) {
                $validator->errors()->add(
                    'display_phone',
                    'Enter both phone fields or leave both blank.'
                );

                return;
            }

            if (filled($supportPhone) && filled($displayPhone)) {
                $displayE164 = '+'.preg_replace('/\D+/', '', $displayPhone);

                if ($displayE164 !== $supportPhone) {
                    $validator->errors()->add(
                        'display_phone',
                        'The display phone must match the support phone.'
                    );
                }
            }
        });
        $validated = $validator->validate();

        $bannerImageUrl = ($validated['banner_image_url'] ?? null) ?: config('brand.assets.banner');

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
            'tagline' => ($validated['tagline'] ?? null) ?: config('brand.tagline'),
            'banner_image_url' => $bannerImageUrl,
            'active_announcement_text' => ($validated['active_announcement_text'] ?? null) ?: '',
            'support_phone' => $validated['support_phone'] ?? null,
            'display_phone' => $validated['display_phone'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'whatsapp_support_greeting' => ($validated['whatsapp_support_greeting'] ?? null)
                ?: StoreSetting::WHATSAPP_SUPPORT_GREETING_DEFAULT,
            'whatsapp_order_greeting' => ($validated['whatsapp_order_greeting'] ?? null)
                ?: StoreSetting::WHATSAPP_ORDER_GREETING_DEFAULT,
        ]);
        $setting->save();

        Cache::forget(StoreSetting::PUBLIC_CACHE_KEY);

        return redirect()->route('admin.settings')->with('success', 'Brand settings updated successfully.');
    }
}
