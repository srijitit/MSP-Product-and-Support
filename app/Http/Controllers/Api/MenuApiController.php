<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;

class MenuApiController extends Controller
{
    public function index()
    {
        $menus = Menu::with('category')
            ->where('is_visible', true)
            ->latest()
            ->get()
            ->map(function (Menu $menu) {
                return [
                    'id' => $menu->id,
                    'category_id' => $menu->category_id,
                    'name' => $menu->name,
                    'name_en' => $menu->name_en ?: $menu->name,
                    'name_bn' => $menu->name_bn ?: $menu->name,
                    'price' => (float) $menu->price,
                    'description' => $menu->description,
                    'description_bn' => $menu->description_bn,
                    'dietary_type' => $menu->dietary_type,
                    'gst_applicable' => (bool) $menu->gst_applicable,
                    'customizations' => $menu->customizations ?? [],
                    'serving_size' => $menu->serving_size,
                    'serving_capacity' => $menu->serving_capacity,
                    'preparation_time' => $menu->preparation_time,
                    'is_available' => (bool) $menu->is_available,
                    'is_visible' => (bool) $menu->is_visible,
                    'image' => $menu->image ? url('uploads/menu/'.$menu->image) : null,
                    'category' => $menu->category ? [
                        'id' => $menu->category->id,
                        'name' => $menu->category->name,
                        'description' => $menu->category->description,
                        'status' => (bool) $menu->category->status,
                    ] : null,
                ];
            });

        return response()->json($menus);
    }

    public function show(Menu $menu)
    {
        $menu->load('category');

        return response()->json([
            'id' => $menu->id,
            'category_id' => $menu->category_id,
            'name' => $menu->name,
            'name_en' => $menu->name_en ?: $menu->name,
            'name_bn' => $menu->name_bn ?: $menu->name,
            'price' => (float) $menu->price,
            'description' => $menu->description,
            'description_bn' => $menu->description_bn,
            'dietary_type' => $menu->dietary_type,
            'gst_applicable' => (bool) $menu->gst_applicable,
            'customizations' => $menu->customizations ?? [],
            'serving_size' => $menu->serving_size,
            'serving_capacity' => $menu->serving_capacity,
            'preparation_time' => $menu->preparation_time,
            'is_available' => (bool) $menu->is_available,
            'is_visible' => (bool) $menu->is_visible,
            'image' => $menu->image ? url('uploads/menu/'.$menu->image) : null,
            'category' => $menu->category ? [
                'id' => $menu->category->id,
                'name' => $menu->category->name,
                'description' => $menu->category->description,
                'status' => (bool) $menu->category->status,
            ] : null,
        ]);
    }
}
