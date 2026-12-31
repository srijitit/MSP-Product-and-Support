<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'pending',
        'preparing',
        'out_for_delivery',
        'delivered',
        'cancelled',
        'confirmed',
        'completed',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Pending',
        'preparing' => 'Preparing',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
    ];

    protected $fillable = [
        'customer_name',
        'phone',
        'delivery_address',
        'notes',
        'total',
        'status',
        'preparation_time',
        'payment_mode',
    ];

    protected $appends = [
        'status_label',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
