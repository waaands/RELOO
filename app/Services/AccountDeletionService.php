<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\AccountDeletionFileCleanup;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AccountDeletionService
{
    /**
     * Permanently removes operational data while retaining the User row and history.
     */
    public function delete(User $admin, User $target): void
    {
        if ($admin->role !== UserRole::Admin || ! $admin->is_active) {
            throw new AccessDeniedHttpException;
        }

        $cleanup = app(AccountDeletionFileCleanupService::class);

        DB::transaction(function () use ($admin, $target): void {
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->getKey());
            $this->assertLockedTarget($lockedTarget);
            $oldEmail = $lockedTarget->email;

            $orders = Order::query()
                ->where(fn ($query) => $query->where('buyer_id', $lockedTarget->id)->orWhere('seller_id', $lockedTarget->id))
                ->whereIn('status', [
                    OrderStatus::PendingConfirmation->value,
                    OrderStatus::Confirmed->value,
                    OrderStatus::ReadyForHandover->value,
                ])
                ->with('items')
                ->lockForUpdate()->get();

            $productIds = $orders->flatMap(fn (Order $order) => $order->items->pluck('product_id'))->filter()->unique();
            $products = Product::withTrashed()->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            foreach ($orders as $order) {
                if ((int) $order->buyer_id === (int) $lockedTarget->id) {
                    foreach ($order->items as $item) {
                        $product = $products->get($item->product_id);
                        if ($product && (int) $product->user_id !== (int) $lockedTarget->id) {
                            $product->increment('stock', (int) $item->quantity);
                        }
                    }
                }
                $order->delete();
            }

            $productsToDelete = Product::withTrashed()->where('user_id', $lockedTarget->id)->lockForUpdate()->get();
            foreach ($productsToDelete as $product) {
                foreach ($product->images()->get() as $image) {
                    if (! ProductImage::isExternalPath($image->path)) {
                        AccountDeletionFileCleanup::create([
                            'user_id' => $lockedTarget->id,
                            'product_id' => $product->id,
                            'disk' => 'public',
                            'path' => $image->path,
                            'queued_at' => now(),
                        ]);
                    }
                }
                $product->forceDelete();
            }

            if ($lockedTarget->avatar_path && ! ProductImage::isExternalPath($lockedTarget->avatar_path)) {
                AccountDeletionFileCleanup::create([
                    'user_id' => $lockedTarget->id,
                    'disk' => 'public',
                    'path' => $lockedTarget->avatar_path,
                    'queued_at' => now(),
                ]);
            }

            $lockedTarget->cart()?->delete();
            DB::table('sessions')->where('user_id', $lockedTarget->id)->delete();
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
            $this->anonymizeRelatedRecords($lockedTarget, $oldEmail);

            // forceFill dipakai karena kolom sistem (anonymized_at, email_verified_at,
            // remember_token) sengaja tidak masuk daftar fillable User. Dengan update()
            // biasa, kolom-kolom tersebut diam-diam diabaikan.
            $lockedTarget->forceFill([
                'name' => 'Akun Tidak Ditemukan',
                'email' => 'akun-'.$lockedTarget->id.'-dihapus@invalid.reloo',
                'password' => Hash::make(Str::random(80)),
                'is_active' => false,
                'avatar_path' => null,
                'phone' => null,
                'student_id' => null,
                'bio' => null,
                'email_verified_at' => null,
                'remember_token' => null,
                'anonymized_at' => now(),
            ])->save();

            DB::table('admin_activity_logs')->insert([
                'actor_id' => $admin->id,
                'actor_name' => $admin->name,
                'actor_email' => $admin->email,
                'action' => 'user.anonymized',
                'target_type' => 'user',
                'target_id' => $lockedTarget->id,
                'target_label' => 'Akun Tidak Ditemukan',
                'reason' => 'Akun User dihapus secara anonim oleh Admin.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $cleanup->process();
    }

    public function assertTargetReady(User $admin, User $target): void
    {
        if ($admin->role !== UserRole::Admin || ! $admin->is_active) {
            throw new AccessDeniedHttpException;
        }

        DB::transaction(function () use ($target): void {
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->getKey());

            $this->assertLockedTarget($lockedTarget);
        });
    }

    private function assertLockedTarget(User $target): void
    {
        if ($target->getKey() === 1) {
            throw new AccessDeniedHttpException('Admin utama tidak dapat dihapus.');
        }
        if ($target->role !== UserRole::User) {
            throw new NotFoundHttpException;
        }
        if ($target->anonymized_at !== null) {
            throw new LogicException('Akun sudah dianonimkan.');
        }
    }

    private function anonymizeRelatedRecords(User $target, string $oldEmail): void
    {
        DB::table('feedbacks')->where('reported_message_sender_id', $target->id)->update([
            'reported_message_sender_name' => 'Akun Tidak Ditemukan',
            'reported_message_sender_email' => 'akun-'.$target->id.'-dihapus@invalid.reloo',
            'updated_at' => now(),
        ]);

        DB::table('notifications')->where('notifiable_type', User::class)->chunkById(200, function ($notifications) use ($target, $oldEmail): void {
            foreach ($notifications as $notification) {
                $data = json_decode((string) $notification->data, true);
                if (! is_array($data)) {
                    continue;
                }
                $changed = false;
                foreach (['actor_id', 'buyer_id', 'seller_id', 'sender_id'] as $key) {
                    if ((int) ($data[$key] ?? 0) === (int) $target->id) {
                        $data[$key] = null;
                        $changed = true;
                    }
                }
                foreach (['actor_name', 'actor_email'] as $key) {
                    if (array_key_exists($key, $data) && ($data[$key] === $target->name || $data[$key] === $oldEmail)) {
                        $data[$key] = 'Akun Tidak Ditemukan';
                        $changed = true;
                    }
                }
                if ($changed) {
                    DB::table('notifications')->where('id', $notification->id)->update(['data' => json_encode($data)]);
                }
            }
        });
    }
}
