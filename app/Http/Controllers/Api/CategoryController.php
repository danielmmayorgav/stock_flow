<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return Category::withCount('products')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80|unique:categories,name']);

        return response()->json(Category::create($data), 201);
    }

    public function destroy(Category $category)
    {
        $category->delete(); // los productos quedan sin categoría (nullOnDelete)

        return response()->noContent();
    }
}
