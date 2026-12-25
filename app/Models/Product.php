<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'category_id',
        'price',
        'slang_price',
        'slug',
        'main_image',
        'images',
        'rating',
        'features',
        'weight_grams',
        'purity',
        'refiner',
    ];

    protected $casts = [
        'price' => 'float',
        'slang_price' => 'float',
        'rating' => 'float',
        'weight_grams' => 'float',
    ];

    /**
     * Turn a stored value (array, JSON, or JSON that was encoded twice by older
     * code) into a plain PHP array.
     */
    protected static function decodeList(mixed $value): array
    {
        for ($i = 0; $i < 3 && is_string($value); $i++) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $value === '' ? [] : [$value];
            }
            $value = $decoded;
        }

        return is_array($value) ? array_values($value) : [];
    }

    /**
     * Full URL for an image stored on the public disk; URLs pass through.
     */
    public static function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        // Full URLs and site paths such as /image/gold-bar.svg pass through.
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    /**
     * main_image is stored as a path on the public disk and read as a full URL.
     * Use getRawOriginal('main_image') when you need the stored path.
     */
    protected function mainImage(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => static::imageUrl($value),
        );
    }

    /**
     * Extra images. The storefront and admin form call JSON.parse() on this
     * field, so it is read as a JSON string of full URLs and stored as JSON.
     */
    protected function images(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => json_encode(array_map(
                fn ($path) => static::imageUrl($path),
                static::decodeList($value)
            )),
            set: fn ($value) => json_encode(static::decodeList($value)),
        );
    }

    /**
     * Feature bullet points: always an array in PHP and JSON.
     */
    protected function features(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => static::decodeList($value),
            set: fn ($value) => json_encode(static::decodeList($value)),
        );
    }

    /**
     * Stored image paths (not URLs) for the extra images.
     */
    public function storedImagePaths(): array
    {
        return static::decodeList($this->getRawOriginal('images'));
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wishlistedBy()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
