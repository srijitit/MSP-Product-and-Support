<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'name' => $this->name,
            'name_en' => $this->name_en ?: $this->name,
            'name_bn' => $this->name_bn ?: $this->name,
            'price' => (float) $this->price,
            'description' => $this->description,
            'description_bn' => $this->description_bn,
            'dietary_type' => $this->dietary_type,
            'gst_applicable' => (bool) $this->gst_applicable,
            'gst_rate' => (float) $this->gst_rate,
            'customizations' => $this->customizations ?? [],
            'variants' => $this->itemVariants->map(fn ($variant): array => [
                'id' => $variant->code,
                'name' => $variant->name_en,
                'name_en' => $variant->name_en,
                'name_bn' => $variant->name_bn,
                'price' => (float) $variant->price,
                'price_adjustment' => $variant->price_type === 'adjustment'
                    ? (float) $variant->price
                    : null,
            ])->values(),
            'add_ons' => $this->itemAddons->map(fn ($addon): array => [
                'id' => $addon->code,
                'name' => $addon->name_en,
                'name_en' => $addon->name_en,
                'name_bn' => $addon->name_bn,
                'price' => (float) $addon->price,
            ])->values(),
            'serving_size' => $this->serving_size,
            'serving_capacity' => $this->serving_capacity,
            'preparation_time' => $this->preparation_time,
            'is_available' => (bool) $this->is_available,
            'is_active' => (bool) $this->is_active,
            'is_visible' => (bool) $this->is_visible,
            'archived_at' => $this->archived_at?->toISOString(),
            'image' => $this->image ? url('uploads/menu/'.$this->image) : null,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'description' => $this->category->description,
                'status' => (bool) $this->category->status,
            ] : null,
        ];
    }
}
