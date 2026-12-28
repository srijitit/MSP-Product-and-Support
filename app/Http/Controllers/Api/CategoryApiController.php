<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryApiController extends Controller
{
    public function index()
    {
        return response()->json(
            Category::where('status', true)
                ->orderBy('name')
                ->get()
        );
    }

    public function show(Category $category)
    {
        return response()->json($category);
    }
}
