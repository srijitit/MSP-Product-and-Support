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
        'support_email',
        'invoice_footer_note',
        'business_gstin',
        'whatsapp_number',
        'whatsapp_support_greeting',
        'whatsapp_order_greeting',
        'merchant_upi_id',
        'merchant_payee_name',
        'upi_enabled',
        'cod_enabled',
        'cod_max_order_amount',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'tagline' => config('brand.tagline'),
            'banner_image_url' => config('brand.assets.banner'),
            'active_announcement_text' => '',
            'support_phone' => null,
            'display_phone' => null,
            'support_email' => null,
            'invoice_footer_note' => null,
            'business_gstin' => null,
            'whatsapp_number' => null,
            'whatsapp_support_greeting' => self::WHATSAPP_SUPPORT_GREETING_DEFAULT,
            'whatsapp_order_greeting' => self::WHATSAPP_ORDER_GREETING_DEFAULT,
            'merchant_upi_id' => null,
            'merchant_payee_name' => null,
            'upi_enabled' => false,
            'cod_enabled' => true,
            'cod_max_order_amount' => '1000.00',
        ]);
    }

    protected function casts(): array
    {
        return [
            'upi_enabled' => 'boolean',
            'cod_enabled' => 'boolean',
            'cod_max_order_amount' => 'decimal:2',
        ];
    }
}
