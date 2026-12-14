<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ConversationService
{
    /**
     * Open (or reuse) the single conversation shared by two users for a product.
     *
     * The database stores a canonical pair key so a buyer-seller pair can never
     * have two rooms, even when the same two users contact each other in the
     * opposite direction or at the same time.
     */
    public function openForProduct(User $initiator, Product $product): Conversation
    {
        $productId = (int) $product->getKey();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return DB::transaction(function () use ($initiator, $productId): Conversation {
                    $lockedProduct = Product::query()->lockForUpdate()->findOrFail($productId);
                    abort_unless($lockedProduct->status === ProductStatus::Active, 404);
                    abort_if(
                        (int) $lockedProduct->user_id === (int) $initiator->getKey(),
                        403,
                        'Anda tidak dapat memulai chat dengan akun sendiri.',
                    );

                    $pairKey = Conversation::pairKeyFor((int) $initiator->getKey(), (int) $lockedProduct->user_id);

                    $conversation = Conversation::query()
                        ->where('pair_key', $pairKey)
                        ->lockForUpdate()
                        ->first();

                    if (! $conversation) {
                        $conversation = Conversation::query()->create([
                            'buyer_id' => $initiator->getKey(),
                            'seller_id' => $lockedProduct->user_id,
                            'pair_key' => $pairKey,
                            'product_id' => $lockedProduct->getKey(),
                            'product_name_snapshot' => $lockedProduct->title,
                        ]);
                    } elseif ($conversation->product_id === null) {
                        $conversation->update([
                            'product_id' => $lockedProduct->getKey(),
                            'product_name_snapshot' => $lockedProduct->title,
                        ]);
                    }

                    $this->addProductContext($conversation, $initiator, $lockedProduct);

                    return $conversation->fresh(['buyer', 'seller', 'product.images']);
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 3) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Ruang percakapan tidak dapat dibuat. Silakan coba lagi.');
    }

    /**
     * Open (or reuse) the single conversation between a buyer and a seller,
     * without requiring an active product. Used by order-related chat entries
     * so a conversation is never duplicated.
     */
    public function openForPair(User $initiator, User $other, ?Product $product = null): Conversation
    {
        $pairKey = Conversation::pairKeyFor((int) $initiator->getKey(), (int) $other->getKey());

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return DB::transaction(function () use ($initiator, $other, $product, $pairKey): Conversation {
                    $conversation = Conversation::query()
                        ->where('pair_key', $pairKey)
                        ->lockForUpdate()
                        ->first();

                    if (! $conversation) {
                        $conversation = Conversation::query()->create([
                            'buyer_id' => $initiator->getKey(),
                            'seller_id' => $other->getKey(),
                            'pair_key' => $pairKey,
                            'product_id' => $product?->getKey(),
                            'product_name_snapshot' => $product?->title,
                        ]);
                    } elseif ($product && $conversation->product_id === null) {
                        $conversation->update([
                            'product_id' => $product->getKey(),
                            'product_name_snapshot' => $product->title,
                        ]);
                    }

                    return $conversation->fresh(['buyer', 'seller', 'product.images']);
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 3) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Ruang percakapan tidak dapat dibuat. Silakan coba lagi.');
    }

    private function addProductContext(Conversation $conversation, User $sender, Product $product): void
    {
        $alreadyHasContext = $conversation->messages()
            ->where('type', 'product_context')
            ->where('product_id', $product->getKey())
            ->exists();

        if ($alreadyHasContext) {
            return;
        }

        $conversation->messages()->create([
            'sender_id' => $sender->getKey(),
            'type' => 'product_context',
            'product_id' => $product->getKey(),
            'product_name_snapshot' => $product->title,
            'body' => $product->title,
        ]);
    }
}
