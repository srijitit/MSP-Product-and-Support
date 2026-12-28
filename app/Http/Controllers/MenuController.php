<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\Request;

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

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'preparation_time' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $menu = new Menu;

        $menu->category_id = $request->category_id;
        $menu->name = $request->name;
        $menu->price = $request->price;
        $menu->description = $request->description;
        $menu->preparation_time = $request->preparation_time;
        $menu->is_available = $request->has('is_available');
        $menu->is_visible = $request->has('is_visible');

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

    public function update(Request $request, Menu $menu)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'preparation_time' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $menu->category_id = $request->category_id;
        $menu->name = $request->name;
        $menu->price = $request->price;
        $menu->description = $request->description;
        $menu->preparation_time = $request->preparation_time;
        $menu->is_available = $request->has('is_available');
        $menu->is_visible = $request->has('is_visible');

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
}
