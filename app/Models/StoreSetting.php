<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    public const PUBLIC_CACHE_KEY = 'brand-settings.public';

    protected $fillable = [
        'tagline',
        'banner_image_url',
        'active_announcement_text',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'tagline' => config('brand.tagline'),
            'banner_image_url' => config('brand.assets.banner'),
            'active_announcement_text' => '',
        ]);
    }
}
