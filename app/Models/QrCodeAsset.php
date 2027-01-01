<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrCodeAsset extends Model
{
    protected $fillable = [
        'name',
        'customer_url',
        'destination_url',
        'source',
        'utm_source',
        'utm_medium',
        'utm_campaign',
    ];
}
