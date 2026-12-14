<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = ['buyer_id', 'seller_id', 'pair_key', 'product_id', 'product_name_snapshot'];

    protected static function booted(): void
    {
        static::saving(function (Conversation $conversation): void {
            if ($conversation->buyer_id !== null && $conversation->seller_id !== null) {
                $conversation->pair_key = self::pairKeyFor(
                    (int) $conversation->buyer_id,
                    (int) $conversation->seller_id,
                );
            }
        });
    }

    public static function pairKeyFor(int $firstUserId, int $secondUserId): string
    {
        $userIds = [$firstUserId, $secondUserId];
        sort($userIds);

        return $userIds[0].':'.$userIds[1];
    }

    public function scopeInvolving(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('buyer_id', $user->getKey())->orWhere('seller_id', $user->getKey()));
    }

    public function involves(User $user): bool
    {
        return $this->buyer_id === $user->getKey() || $this->seller_id === $user->getKey();
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Stored product-context rows, in the order products entered this room.
     * One buyer-seller pair has a single room, so several products can
     * legitimately appear here over time.
     */
    public function productContextMessages(): HasMany
    {
        return $this->messages()
            ->where('type', 'product_context')
            ->whereNotNull('product_id')
            ->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }
}
