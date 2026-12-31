<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuApiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'dietary_type' => ['nullable', 'in:veg,non_veg,both'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $query = Menu::with(['category', 'itemVariants', 'itemAddons'])
            ->where('is_active', true)
            ->where('is_visible', true)
            ->whereNull('archived_at');

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['dietary_type'])) {
            $query->where('dietary_type', $filters['dietary_type']);
        }

        if (isset($filters['is_available'])) {
            $query->where('is_available', $request->boolean('is_available'));
        }

        $menus = $query->latest()->get();

        return response()->json(
            $menus->map(fn (Menu $menu) => (new MenuResource($menu))->resolve($request))
        );
    }

    public function show(Menu $menu)
    {
        abort_unless($menu->is_active && $menu->is_visible && ! $menu->archived_at, 404);
        $menu->load(['category', 'itemVariants', 'itemAddons']);

        return response()->json((new MenuResource($menu))->resolve(request()));
    }
}
