<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('category')->latest()->get();

        return view('admin.menu.index', compact('menus'));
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

        return view('admin.menu.edit', compact('menu', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name_en' => 'required|string|max:255',
            'name_bn' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'description_bn' => 'nullable|string',
            'dietary_type' => 'required|in:veg,non_veg',
            'gst_applicable' => 'nullable|boolean',
            'customizations' => 'nullable|json',
            'serving_size' => 'required|in:single_plate,family_pack,per_item',
            'serving_capacity' => 'nullable|integer|min:1|max:20',
            'preparation_time' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $menu = new Menu;
        $menu->fill([
            ...$validated,
            'name' => $validated['name_en'],
            'gst_applicable' => $request->boolean('gst_applicable'),
            'customizations' => $this->decodeCustomizations($validated['customizations'] ?? null),
            'is_available' => $request->has('is_available'),
            'is_visible' => $request->has('is_visible'),
        ]);

        if ($request->hasFile('image')) {
            $image = $request->file('image');

            $imageName = time().'_'.$image->getClientOriginalName();

            $image->move(
                public_path('uploads/menu'),
                $imageName
            );

            $menu->image = $imageName;
        }

        $menu->save();

        return redirect()
            ->route('admin.menu')
            ->with('success', 'Menu item added successfully.');
    }

    // update menu

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name_en' => 'required|string|max:255',
            'name_bn' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'description_bn' => 'nullable|string',
            'dietary_type' => 'required|in:veg,non_veg',
            'gst_applicable' => 'nullable|boolean',
            'customizations' => 'nullable|json',
            'serving_size' => 'required|in:single_plate,family_pack,per_item',
            'serving_capacity' => 'nullable|integer|min:1|max:20',
            'preparation_time' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $menu->fill([
            ...$validated,
            'name' => $validated['name_en'],
            'gst_applicable' => $request->boolean('gst_applicable'),
            'customizations' => $this->decodeCustomizations($validated['customizations'] ?? null),
            'is_available' => $request->has('is_available'),
            'is_visible' => $request->has('is_visible'),
        ]);

        if ($request->hasFile('image')) {
            $image = $request->file('image');

            $imageName = time().'_'.$image->getClientOriginalName();

            $image->move(
                public_path('uploads/menu'),
                $imageName
            );

            $menu->image = $imageName;
        }

        $menu->save();

        return redirect()
            ->route('admin.menu')
            ->with('success', 'Menu item updated successfully.');
    }

    private function decodeCustomizations(?string $value): array
    {
        if (! $value) {
            return [];
        }

        try {
            $customizations = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'customizations' => 'Customizations must be valid JSON.',
            ]);
        }

        $validator = Validator::make(
            ['customizations' => $customizations],
            ['customizations' => ['required', 'array']]
        );

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'customizations' => 'Customizations must be a JSON array.',
            ]);
        }

        return $customizations;
    }
}
