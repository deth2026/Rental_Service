<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::orderBy('name')->get());
    }

    private function rules(?Category $category = null): array
    {
        return [
            'name' => 'required|string|max:100|unique:categories,name' . ($category ? ',' . $category->id : ''),
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|in:active,inactive',
        ];
    }

    public function store(Request $_request)
    {
        $record = Category::create($_request->validate($this->rules(), ['name.unique' => 'A category with this name already exists.']));

        return response()->json($record, 201);
    }

    public function show(Category $category)
    {
        return response()->json($category);
    }

    public function update(Request $_request, Category $category)
    {
        $category->update($_request->validate($this->rules($category), ['name.unique' => 'A category with this name already exists.']));

        return response()->json($category->fresh());
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }
}
