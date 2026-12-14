<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'sort_order', 'is_primary'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): string
    {
        return self::isExternalPath($this->path)
            ? $this->path
            : Storage::disk('public')->url($this->path);
    }

    public static function isExternalPath(string $path): bool
    {
        return filter_var($path, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($path, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
