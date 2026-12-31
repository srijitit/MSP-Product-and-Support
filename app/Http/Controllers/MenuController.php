<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Services\MenuActiveItemCap;
use App\Services\MenuWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index(Request $request, MenuActiveItemCap $activeItemCap)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'dietary_type' => ['nullable', Rule::in(['veg', 'non_veg', 'both'])],
            'is_available' => ['nullable', 'boolean'],
            'archived' => ['nullable', 'boolean'],
        ]);
        $showArchived = $request->boolean('archived');
        $query = Menu::with('category');

        if ($showArchived) {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['dietary_type'])) {
            $query->where('dietary_type', $filters['dietary_type']);
        }

        if (isset($filters['is_available'])) {
            $query->where('is_available', $request->boolean('is_available'));
        }

        $menus = $query->latest()->paginate(30)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();
        $activeItemCount = $activeItemCap->count();
        $activeItemCapLimit = $activeItemCap->limit();

        return view('admin.menu.index', compact(
            'menus',
            'categories',
            'showArchived',
            'filters',
            'activeItemCount',
            'activeItemCapLimit'
        ));
    }

    public function create()
    {
        $categories = Category::where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.menu.create', compact('categories'));
    }

    // edit menu
    public function edit(Menu $menu)
    {
        $categories = Category::where('status', true)
            ->orderBy('name')
            ->get();
        $menu->load(['itemVariants', 'itemAddons']);
        $variants = $menu->itemVariants->map(fn ($variant): array => [
            'id' => $variant->code,
            'name' => $variant->name_en,
            'name_bn' => $variant->name_bn,
            ...($variant->price_type === 'adjustment'
                ? ['price_adjustment' => (float) $variant->price]
                : ['price' => (float) $variant->price]),
        ])->all();
        $addOns = $menu->itemAddons->map(fn ($addon): array => [
            'id' => $addon->code,
            'name' => $addon->name_en,
            'name_bn' => $addon->name_bn,
            'price' => (float) $addon->price,
        ])->all();

        return view('admin.menu.edit', compact('menu', 'categories', 'variants', 'addOns'));
    }

    public function store(Request $request, MenuWriter $writer): RedirectResponse
    {
        $writer->save($writer->validate($request));

        return redirect()
            ->route('admin.menu')
            ->with('success', 'Menu item added successfully.');
    }

    public function update(Request $request, Menu $menu, MenuWriter $writer): RedirectResponse
    {
        $writer->save($writer->validate($request, partial: true), $menu);

        return redirect()
            ->route('admin.menu')
            ->with('success', 'Menu item updated successfully.');
    }

    public function toggleAvailability(Menu $menu): RedirectResponse
    {
        abort_if($menu->archived_at, 409);

        $menu->is_available = ! $menu->is_available;
        $menu->save();

        return redirect()->route('admin.menu')
            ->with('success', 'Menu stock status updated.');
    }

    public function archive(Menu $menu): RedirectResponse
    {
        $menu->archived_at = now();
        $menu->is_active = false;
        $menu->save();

        return redirect()->route('admin.menu', ['archived' => 1])
            ->with('success', 'Menu item archived.');
    }

    public function restore(Menu $menu, MenuActiveItemCap $activeItemCap): RedirectResponse
    {
        DB::transaction(function () use ($menu, $activeItemCap): void {
            $activeItemCap->assertCanActivate($menu);
            $menu->archived_at = null;
            $menu->is_active = true;
            $menu->save();
        });

        return redirect()->route('admin.menu')
            ->with('success', 'Menu item restored.');
    }
}
