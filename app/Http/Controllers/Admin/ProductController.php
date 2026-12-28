<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Inertia\Inertia;

class ProductController extends Controller
{
    /** Max image size in kilobytes (12 MB). */
    private const MAX_IMAGE_KB = 12 * 1024;

    public function index()
    {
        $products = Product::with('category')->latest()->get();

        return Inertia::render('Admin/Product', ['products' => $products]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'slang_price' => 'nullable|numeric|min:0',
            'main_image' => ['required', File::image()->max(self::MAX_IMAGE_KB)],
            'images' => 'nullable|array|max:10',
            'images.*' => ['image', 'max:' . self::MAX_IMAGE_KB],
            'rating' => 'nullable|numeric|between:1,5',
            'features' => 'nullable|array',
            'features.*' => 'string|max:255',
            'weight_grams' => 'nullable|numeric|min:0.001|max:100000',
            'purity' => 'nullable|string|max:20',
            'refiner' => 'nullable|string|max:100',
        ]);

        $slug = $this->uniqueSlug($validated['name']);

        $product = Product::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'category_id' => $validated['category_id'],
            'price' => $validated['price'],
            'slang_price' => $validated['slang_price'] ?? $validated['price'],
            'slug' => $slug,
            'main_image' => $this->storeImage($request->file('main_image'), $slug . '_main'),
            'images' => $this->storeImages($request->file('images', []), $slug),
            'rating' => $validated['rating'] ?? 3.2,
            'features' => $validated['features'] ?? [],
            'weight_grams' => $validated['weight_grams'] ?? null,
            'purity' => $validated['purity'] ?? null,
            'refiner' => $validated['refiner'] ?? null,
        ]);

        return Inertia::render('Admin/Product', [
            'products' => Product::with('category')->latest()->get(),
            'product' => $product->load('category'),
            'success' => 'Product created successfully!',
        ]);
    }

    public function show(Product $product)
    {
        return response()->json($product->load('category'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'slang_price' => 'nullable|numeric|min:0',
            'main_image' => ['nullable'],
            'images' => 'nullable|array|max:10',
            'images.*' => ['nullable'],
            'rating' => 'nullable|numeric|between:1,5',
            'features' => 'nullable|array',
            'features.*' => 'string|max:255',
            'weight_grams' => 'nullable|numeric|min:0.001|max:100000',
            'purity' => 'nullable|string|max:20',
            'refiner' => 'nullable|string|max:100',
        ]);

        // The edit form sends back the old image URL as text when the image
        // isn't changed, so only validate real uploads as images.
        if ($request->hasFile('main_image')) {
            $request->validate(['main_image' => [File::image()->max(self::MAX_IMAGE_KB)]]);
        }
        $newImages = array_filter($request->file('images', []), fn ($f) => $f instanceof UploadedFile);
        if ($newImages) {
            foreach ($newImages as $file) {
                validator(['file' => $file], ['file' => ['image', 'max:' . self::MAX_IMAGE_KB]])->validate();
            }
        }

        $slug = $product->name === $validated['name']
            ? $product->slug
            : $this->uniqueSlug($validated['name'], $product->id);

        $mainImagePath = $product->getRawOriginal('main_image');
        if ($request->hasFile('main_image')) {
            $this->deleteStoredImage($mainImagePath);
            $mainImagePath = $this->storeImage($request->file('main_image'), $slug . '_main');
        }

        $imagePaths = array_merge($product->storedImagePaths(), $this->storeImages($newImages, $slug));

        $product->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? $product->description,
            'category_id' => $validated['category_id'],
            'price' => $validated['price'],
            'slang_price' => $validated['slang_price'] ?? $product->slang_price,
            'slug' => $slug,
            'main_image' => $mainImagePath,
            'images' => $imagePaths,
            'rating' => $validated['rating'] ?? $product->rating,
            'features' => array_key_exists('features', $validated) ? ($validated['features'] ?? []) : $product->features,
            'weight_grams' => array_key_exists('weight_grams', $validated) ? $validated['weight_grams'] : $product->weight_grams,
            'purity' => array_key_exists('purity', $validated) ? $validated['purity'] : $product->purity,
            'refiner' => array_key_exists('refiner', $validated) ? $validated['refiner'] : $product->refiner,
        ]);

        return Inertia::render('Admin/Product', [
            'products' => Product::with('category')->latest()->get(),
            'product' => $product->fresh('category'),
            'success' => 'Product updated successfully!',
        ]);
    }

    public function destroy(Product $product)
    {
        $this->deleteStoredImage($product->getRawOriginal('main_image'));
        foreach ($product->storedImagePaths() as $path) {
            $this->deleteStoredImage($path);
        }

        $product->delete();

        return Inertia::render('Admin/Product', [
            'products' => Product::with('category')->latest()->get(),
            'product' => $product,
            'success' => 'Product deleted successfully.',
        ]);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;

        while (Product::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function storeImage(UploadedFile $file, string $prefix): string
    {
        // Use the extension worked out from the file's contents, not the name the client sent.
        $name = $prefix . '_' . uniqid() . '.' . ($file->guessExtension() ?: 'jpg');

        return $file->storeAs('products', $name, 'public');
    }

    /** @param UploadedFile[] $files */
    private function storeImages(array $files, string $slug): array
    {
        $paths = [];
        foreach (array_values($files) as $index => $file) {
            if ($file instanceof UploadedFile) {
                $paths[] = $this->storeImage($file, $slug . '_' . $index);
            }
        }

        return $paths;
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
