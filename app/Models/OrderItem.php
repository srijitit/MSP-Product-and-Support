<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'menu_id',
        'quantity',
        'price',
        'total',
        'gst_applicable',
        'gst_rate',
        'customizations',
        'special_instructions',
    ];

    protected function casts(): array
    {
        return [
            'gst_applicable' => 'boolean',
            'gst_rate' => 'decimal:2',
            'customizations' => 'array',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
