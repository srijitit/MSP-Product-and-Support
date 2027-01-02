<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BrandSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $settings = Cache::remember(StoreSetting::PUBLIC_CACHE_KEY, 300, function (): array {
            $storeSetting = StoreSetting::current();

            return [
                'name' => config('brand.name'),
                'tagline' => $storeSetting->tagline ?: config('brand.tagline'),
                'active_announcement_text' => $storeSetting->active_announcement_text ?: '',
                'banner_image_url' => $storeSetting->banner_image_url ?: config('brand.assets.banner'),
                'logo_image_url' => config('brand.assets.logo'),
                'banner_fallback_url' => config('brand.assets.banner'),
                'support_phone' => $storeSetting->support_phone ?: '',
                'display_phone' => $storeSetting->display_phone ?: '',
                'support_email' => $storeSetting->support_email ?: '',
                'invoice_footer_note' => $storeSetting->invoice_footer_note ?: '',
                'business_gstin' => $storeSetting->business_gstin ?: '',
                'whatsapp_number' => $storeSetting->whatsapp_number ?: '',
                'whatsapp_support_greeting' => $storeSetting->whatsapp_support_greeting
                    ?: StoreSetting::WHATSAPP_SUPPORT_GREETING_DEFAULT,
                'whatsapp_order_greeting' => $storeSetting->whatsapp_order_greeting
                    ?: StoreSetting::WHATSAPP_ORDER_GREETING_DEFAULT,
                'upi_enabled' => (bool) $storeSetting->upi_enabled,
                'cod_enabled' => (bool) $storeSetting->cod_enabled,
                'cod_max_order_amount' => (float) $storeSetting->cod_max_order_amount,
            ];
        });

        $response = response()->json($settings);
        $response->setEtag(hash('sha256', json_encode($settings, JSON_THROW_ON_ERROR)));
        $response->headers->set('Cache-Control', 'public, max-age=300, s-maxage=300, stale-while-revalidate=60');

        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }
}
