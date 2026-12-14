<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'category_id', 'title', 'slug', 'description', 'price', 'condition', 'stock', 'status', 'moderation_note', 'moderated_by', 'moderated_at'];

    protected $attributes = ['stock' => 1, 'status' => 'active'];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'condition' => ProductCondition::class,
            'moderated_at' => 'datetime',
        ];
    }

    public function canBePurchasedBy(User $buyer): bool
    {
        return ! $this->trashed()
            && $this->user_id !== $buyer->getKey()
            && $this->status === ProductStatus::Active
            && $this->stock > 0;
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function moderationEvents(): HasMany
    {
        return $this->hasMany(ProductModerationEvent::class)->latest();
    }
}
