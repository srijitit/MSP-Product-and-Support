<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'pending_payment_verification' => 'Pending payment verification',
    ];

    protected $fillable = [
        'customer_name',
        'customer_email',
        'phone',
        'delivery_address',
        'notes',
        'total',
        'status',
        'rejection_reason',
        'preparation_time',
        'status_version',
        'payment_mode',
        'payment_status',
        'idempotency_key',
        'request_fingerprint',
        'payment_confirmation_token_hash',
        'utr',
        'payment_claimed_at',
        'payment_verified_at',
        'payment_verified_by_admin_id',
        'delivery_fee',
        'upi_payment_uri',
    ];

    protected $appends = [
        'status_label',
    ];

    protected $hidden = [
        'customer_email',
        'rejection_reason',
        'idempotency_key',
        'request_fingerprint',
        'payment_confirmation_token_hash',
        'upi_payment_uri',
        'utr',
        'payment_verified_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'payment_claimed_at' => 'immutable_datetime',
            'payment_verified_at' => 'immutable_datetime',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function paymentAudits(): HasMany
    {
        return $this->hasMany(OrderPaymentAudit::class)->orderBy('occurred_at');
    }

    public function paymentVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'payment_verified_by_admin_id');
    }
}
