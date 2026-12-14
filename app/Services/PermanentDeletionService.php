<?php

namespace App\Services;

use App\Models\AccountDeletionFileCleanup;
use App\Models\AdminActivityLog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductModerationEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PermanentDeletionService
{
    public function deleteProduct(Product $product, User $actor, string $reason): void
    {
        $id = $product->getKey();

        $cleanup = app(AccountDeletionFileCleanupService::class);
        DB::transaction(function () use ($actor, $reason, $id): void {
            $lockedProduct = Product::withTrashed()->lockForUpdate()->findOrFail($id);

            if ($lockedProduct->orderItems()->exists()) {
                throw new RuntimeException('Produk ini memiliki riwayat transaksi dan tidak dapat dihapus permanen.');
            }

            $paths = $lockedProduct->images()->pluck('path')->all();
            $title = $lockedProduct->title;
            ProductModerationEvent::create([
                'product_id' => $id,
                'product_title' => $title,
                'actor_id' => $actor->getKey(),
                'actor_name' => $actor->name,
                'action' => 'permanently_deleted',
                'reason' => $reason,
            ]);
            AdminActivityLog::record($actor, 'product.permanently_deleted', 'product', $id, $title, $reason);
            foreach (array_filter($paths, fn (string $path): bool => ! ProductImage::isExternalPath($path)) as $path) {
                AccountDeletionFileCleanup::create([
                    'product_id' => $id,
                    'disk' => 'public',
                    'path' => $path,
                    'queued_at' => now(),
                ]);
            }
            $lockedProduct->forceDelete();
        });
        $cleanup->process();
    }
}
