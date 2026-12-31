<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'menu_items';

    protected $fillable = [
        'category_id',
        'catalog_key',
        'name',
        'name_en',
        'name_bn',
        'price',
        'image',
        'description',
        'description_bn',
        'dietary_type',
        'gst_applicable',
        'gst_rate',
        'customizations',
        'serving_size',
        'serving_capacity',
        'preparation_time',
        'is_available',
        'is_active',
        'is_visible',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'customizations' => 'array',
            'gst_applicable' => 'boolean',
            'gst_rate' => 'decimal:2',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
            'is_visible' => 'boolean',
            'serving_capacity' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function itemVariants(): HasMany
    {
        return $this->hasMany(ItemVariant::class, 'menu_item_id')->orderBy('id');
    }

    public function itemAddons(): HasMany
    {
        return $this->hasMany(ItemAddon::class, 'menu_item_id')->orderBy('id');
    }
}
