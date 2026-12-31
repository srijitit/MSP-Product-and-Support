<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Services\MenuActiveItemCap;
use App\Services\MenuWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminMenuApiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'dietary_type' => ['nullable', 'in:veg,non_veg,both'],
            'is_available' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'archived' => ['nullable', 'boolean'],
        ]);
        $query = Menu::with(['category', 'itemVariants', 'itemAddons']);

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['dietary_type'])) {
            $query->where('dietary_type', $filters['dietary_type']);
        }

        if (isset($filters['is_available'])) {
            $query->where('is_available', $request->boolean('is_available'));
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if (isset($filters['archived'])) {
            $filters['archived']
                ? $query->whereNotNull('archived_at')
                : $query->whereNull('archived_at');
        }

        $menus = $query->latest()->get();

        return response()->json(
            $menus->map(fn (Menu $menu) => (new MenuResource($menu))->resolve($request))
        );
    }

    public function store(Request $request, MenuWriter $writer)
    {
        $menu = $writer->save($writer->validate($request));

        return response()->json(
            (new MenuResource($menu))->resolve($request),
            201
        );
    }

    public function show(Request $request, Menu $menu)
    {
        $menu->load(['category', 'itemVariants', 'itemAddons']);

        return response()->json((new MenuResource($menu))->resolve($request));
    }

    public function update(Request $request, Menu $menu, MenuWriter $writer)
    {
        $menu = $writer->save(
            $writer->validate($request, partial: true),
            $menu
        );

        return response()->json((new MenuResource($menu))->resolve($request));
    }

    public function destroy(Request $request, Menu $menu)
    {
        $menu->archived_at = now();
        $menu->is_active = false;
        $menu->save();
        $menu->load(['category', 'itemVariants', 'itemAddons']);

        return response()->json((new MenuResource($menu))->resolve($request));
    }

    public function restore(Request $request, Menu $menu, MenuActiveItemCap $activeItemCap)
    {
        return DB::transaction(function () use ($request, $menu, $activeItemCap) {
            $activeItemCap->assertCanActivate($menu);
            $menu->archived_at = null;
            $menu->is_active = true;
            $menu->save();
            $menu->load(['category', 'itemVariants', 'itemAddons']);

            return response()->json((new MenuResource($menu))->resolve($request));
        });
    }

    public function updateStock(Request $request, Menu $menu)
    {
        abort_if($menu->archived_at, 409);

        $validated = $request->validate([
            'is_available' => ['required', 'boolean'],
        ]);
        $menu->is_available = $validated['is_available'];
        $menu->save();
        $menu->load(['category', 'itemVariants', 'itemAddons']);

        return response()->json((new MenuResource($menu))->resolve($request));
    }
}
