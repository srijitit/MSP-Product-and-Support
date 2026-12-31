<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    public const PUBLIC_CACHE_KEY = 'brand-settings.public';
    public const WHATSAPP_SUPPORT_GREETING_DEFAULT = 'Hello! I need help with my order.';
    public const WHATSAPP_ORDER_GREETING_DEFAULT = 'Hello! Please find my order details below.';

    protected $fillable = [
        'tagline',
        'banner_image_url',
        'active_announcement_text',
        'support_phone',
        'display_phone',
        'whatsapp_number',
        'whatsapp_support_greeting',
        'whatsapp_order_greeting',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'tagline' => config('brand.tagline'),
            'banner_image_url' => config('brand.assets.banner'),
            'active_announcement_text' => '',
            'support_phone' => null,
            'display_phone' => null,
            'whatsapp_number' => null,
            'whatsapp_support_greeting' => self::WHATSAPP_SUPPORT_GREETING_DEFAULT,
            'whatsapp_order_greeting' => self::WHATSAPP_ORDER_GREETING_DEFAULT,
        ]);
    }
}
