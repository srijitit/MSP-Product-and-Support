<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'name_en',
        'name_bn',
        'price',
        'image',
        'description',
        'description_bn',
        'dietary_type',
        'gst_applicable',
        'customizations',
        'serving_size',
        'serving_capacity',
        'preparation_time',
        'is_available',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'customizations' => 'array',
            'gst_applicable' => 'boolean',
            'is_available' => 'boolean',
            'is_visible' => 'boolean',
            'serving_capacity' => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
