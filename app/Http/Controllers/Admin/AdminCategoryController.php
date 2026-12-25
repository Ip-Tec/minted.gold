<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AdminCategoryController extends Controller
{
    private const PAGE = 'Admin/CategoriesPage';

    public function index()
    {
        return Inertia::render(self::PAGE, [
            'categories' => Category::all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:12288', // 12 MB
        ]);

        $category = Category::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'image' => $request->hasFile('image')
                ? $this->storeImage($request->file('image'), $validated['name'])
                : null,
            'created_by' => Auth::id(),
        ]);

        return Inertia::render(self::PAGE, [
            'categories' => Category::all(),
            'category' => $category,
            'success' => 'Category created successfully.',
        ]);
    }

    public function show(Category $category)
    {
        return Inertia::render(self::PAGE, ['categories' => Category::all(), 'category' => $category]);
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'image' => 'nullable',
        ]);

        $category->name = $validated['name'];
        $category->description = $validated['description'] ?? null;

        if ($request->hasFile('image')) {
            $request->validate(['image' => 'image|max:5120']); // 5 MB
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }
            $category->image = $this->storeImage($request->file('image'), $validated['name']);
        }

        $category->save();

        return Inertia::render(self::PAGE, [
            'categories' => Category::all(),
            'category' => $category,
            'success' => 'Category updated successfully.',
        ]);
    }

    /**
     * Deleting a category also deletes its products (the database cascades).
     */
    public function destroy(Category $category)
    {
        if ($category->image) {
            Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        return Inertia::render(self::PAGE, [
            'categories' => Category::all(),
            'message' => 'Category deleted successfully.',
        ]);
    }

    private function storeImage(UploadedFile $file, string $name): string
    {
        $fileName = Str::slug($name) . '_' . uniqid() . '.' . ($file->guessExtension() ?: 'jpg');

        return $file->storeAs('category_images', $fileName, 'public');
    }
}
