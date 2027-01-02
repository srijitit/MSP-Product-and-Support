<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $admin = Admin::where('email', $credentials['email'])->first();

        if (
            $admin
            && in_array($admin->role, Admin::ROLES, true)
            && Hash::check($credentials['password'], $admin->password)
        ) {
            $request->session()->regenerate();
            $request->session()->put([
                'admin_id' => $admin->id,
                'admin_role' => $admin->role,
                'admin_name' => $admin->name,
            ]);

            return $admin->role === Admin::ROLE_KITCHEN_STAFF
                ? redirect()->route('admin.kitchen')
                : redirect()->route('admin.dashboard');
        }

        return back()->with('error', 'Invalid email or password.');
    }

    public function dashboard()
    {
        if (session('admin_role') === Admin::ROLE_KITCHEN_STAFF) {
            return redirect()->route('admin.kitchen');
        }

        return view('admin.dashboard', [
            'adminName' => session('admin_name', 'Admin'),
            'brandSettings' => StoreSetting::current(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function updateOrderStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
            'preparation_time' => 'nullable|integer|min:1|max:180',
            'rejection_reason' => 'nullable|string|min:3|max:500',
            'expected_status_version' => 'nullable|integer|min:0',
        ]);

        if ($request->status === 'cancelled' && ! $request->filled('rejection_reason')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'A rejection reason is required.',
                ], 422);
            }

            return back()->withErrors(['rejection_reason' => 'A rejection reason is required.']);
        }

        $adminId = (int) $request->session()->get('admin_id');

        $result = DB::transaction(function () use ($request, $order, $adminId): array {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($request->filled('expected_status_version')
                && (int) $request->expected_status_version !== (int) $lockedOrder->status_version
            ) {
                abort(409, 'This order changed while you were viewing it. Refresh and try again.');
            }

            $fromStatus = $lockedOrder->status;
            $toStatus = (string) $request->status;
            $allowed = [
                'pending' => ['preparing', 'confirmed', 'cancelled', 'completed'],
                'confirmed' => ['preparing', 'cancelled', 'completed'],
                'pending_payment_verification' => ['preparing', 'out_for_delivery', 'cancelled'],
                'preparing' => ['out_for_delivery', 'cancelled'],
                'out_for_delivery' => ['delivered', 'cancelled'],
                'delivered' => [],
                'completed' => [],
                'cancelled' => [],
            ];

            if (! in_array($toStatus, $allowed[$fromStatus] ?? [], true)) {
                abort(409, "Order cannot move from {$fromStatus} to {$toStatus}.");
            }

            if (
                $lockedOrder->payment_mode === 'upi'
                && $lockedOrder->payment_status !== 'verified'
                && $toStatus !== 'cancelled'
            ) {
                $message = 'Verify the UPI payment before moving this order into preparation or delivery.';
                if ($request->expectsJson()) {
                    abort(422, $message);
                }
                throw ValidationException::withMessages(['status' => $message]);
            }

            $preparationTime = $request->filled('preparation_time')
                ? (int) $request->preparation_time
                : $lockedOrder->preparation_time;

            if ($toStatus === 'pending') {
                $preparationTime = null;
            }

            $lockedOrder->forceFill([
                'status' => $toStatus,
                'preparation_time' => $preparationTime,
                'rejection_reason' => $toStatus === 'cancelled'
                    ? trim((string) $request->rejection_reason)
                    : null,
                'status_version' => (int) $lockedOrder->status_version + 1,
            ])->save();

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'admin_id' => $adminId ?: null,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'action' => $toStatus === 'cancelled'
                    ? 'rejected'
                    : ($fromStatus === 'pending' || $fromStatus === 'confirmed' ? 'accepted' : 'advanced'),
                'reason' => $toStatus === 'cancelled'
                    ? trim((string) $request->rejection_reason)
                    : null,
                'preparation_time' => $preparationTime,
                'status_version' => $lockedOrder->status_version,
            ]);

            Log::info('Restaurant order status action', [
                'order_id' => $lockedOrder->id,
                'admin_id' => $adminId ?: null,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'status_version' => $lockedOrder->status_version,
            ]);

            return [
                'id' => $lockedOrder->id,
                'status' => $lockedOrder->status,
                'preparation_time' => $lockedOrder->preparation_time,
                'status_version' => $lockedOrder->status_version,
                'rejection_reason' => $lockedOrder->rejection_reason,
            ];
        });

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.kitchen')->with('success', 'Order status updated successfully.');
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
            'support_email' => ['nullable', 'string', 'email:rfc,filter', 'max:254'],
            'invoice_footer_note' => ['nullable', 'string', 'max:500'],
            'business_gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            'whatsapp_support_greeting' => ['nullable', 'string', 'max:500'],
            'whatsapp_order_greeting' => ['nullable', 'string', 'max:500'],
            'merchant_upi_id' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{1,63}@[A-Za-z][A-Za-z0-9.-]{1,63}$/',
            ],
            'merchant_payee_name' => ['nullable', 'string', 'max:100'],
            'upi_enabled' => ['nullable', 'boolean'],
            'cod_enabled' => ['nullable', 'boolean'],
            'cod_max_order_amount' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:99999999.99',
            ],
            'banner_image' => [
                'nullable',
                'file',
                'mimetypes:image/svg+xml,image/webp',
                'max:2048',
            ],
        ]);
        $validator->after(function ($validator) use ($request): void {
            if ($request->boolean('cod_enabled')) {
                $maximum = $request->input('cod_max_order_amount');

                if (! is_numeric($maximum) || (float) $maximum <= 0) {
                    $validator->errors()->add(
                        'cod_max_order_amount',
                        'Enter a positive maximum order amount before enabling Cash on Delivery.'
                    );
                }
            }
        });
        $validator->after(function ($validator) use ($request): void {
            if (
                $request->boolean('upi_enabled')
            ) {
                if (! filled($request->input('merchant_upi_id'))) {
                    $validator->errors()->add('merchant_upi_id', 'Enter the merchant UPI ID before enabling UPI payments.');
                }

                if (! filled($request->input('merchant_payee_name'))) {
                    $validator->errors()->add('merchant_payee_name', 'Enter the payee name before enabling UPI payments.');
                }
            }
        });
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
            'support_email' => ($validated['support_email'] ?? null) ?: null,
            'invoice_footer_note' => ($validated['invoice_footer_note'] ?? null) ?: null,
            'business_gstin' => isset($validated['business_gstin'])
                ? strtoupper($validated['business_gstin'])
                : null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'whatsapp_support_greeting' => ($validated['whatsapp_support_greeting'] ?? null)
                ?: StoreSetting::WHATSAPP_SUPPORT_GREETING_DEFAULT,
            'whatsapp_order_greeting' => ($validated['whatsapp_order_greeting'] ?? null)
                ?: StoreSetting::WHATSAPP_ORDER_GREETING_DEFAULT,
            'merchant_upi_id' => ($validated['merchant_upi_id'] ?? null) ?: null,
            'merchant_payee_name' => ($validated['merchant_payee_name'] ?? null) ?: null,
            'upi_enabled' => (bool) ($validated['upi_enabled'] ?? false),
            'cod_enabled' => array_key_exists('cod_enabled', $validated)
                ? (bool) $validated['cod_enabled']
                : (bool) ($setting->cod_enabled ?? true),
            'cod_max_order_amount' => isset($validated['cod_max_order_amount'])
                ? number_format((float) $validated['cod_max_order_amount'], 2, '.', '')
                : ($setting->cod_max_order_amount ?? '1000.00'),
        ]);
        $setting->save();

        Cache::forget(StoreSetting::PUBLIC_CACHE_KEY);

        return redirect()->route('admin.settings')->with('success', 'Brand settings updated successfully.');
    }
}
