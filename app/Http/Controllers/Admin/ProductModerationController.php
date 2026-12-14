<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeedbackType;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Feedback;
use App\Models\Product;
use App\Models\ProductModerationEvent;
use App\Models\User;
use App\Notifications\MarketplaceActivityNotification;
use App\Services\PermanentDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProductModerationController extends Controller
{
    public function moderate(Request $request, Product $product): RedirectResponse
    {
        abort_if($product->trashed(), 404);
        $validated = $request->validate([
            'status' => ['required', Rule::in([ProductStatus::Active->value, ProductStatus::Hidden->value, ProductStatus::Inactive->value])],
            'reason' => ['required', 'string', 'min:10', 'max:1500'],
        ]);

        $actor = $request->user();
        $action = match ($validated['status']) {
            ProductStatus::Active->value => 'activated',
            ProductStatus::Hidden->value => 'hidden',
            ProductStatus::Inactive->value => 'deactivated',
        };

        DB::transaction(function () use ($product, $actor, $validated, $action): void {
            $product->update([
                'status' => $validated['status'],
                'moderation_note' => $validated['reason'],
                'moderated_by' => $actor->getKey(),
                'moderated_at' => now(),
            ]);

            ProductModerationEvent::create([
                'product_id' => $product->getKey(),
                'product_title' => $product->title,
                'actor_id' => $actor->getKey(),
                'actor_name' => $actor->name,
                'action' => $action,
                'reason' => $validated['reason'],
            ]);
            AdminActivityLog::record($actor, 'product.'.$action, 'product', $product->getKey(), $product->title, $validated['reason']);
            $product->loadMissing('seller');
            if ($product->seller) {
                $product->seller->notify(MarketplaceActivityNotification::forProductModerated($product, $actor, $action));
            }

            $this->notifyProductReporters($product, $actor, $action);
        });

        return back()->with('success', 'Status produk dimoderasi dan alasan tersimpan pada riwayatnya.');
    }

    public function removeFromPublic(Request $request, Product $product): RedirectResponse
    {
        abort_if($product->trashed(), 404);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1500'],
        ]);
        $actor = $request->user();

        DB::transaction(function () use ($product, $actor, $validated): void {
            $product->update([
                'status' => ProductStatus::Hidden,
                'moderation_note' => $validated['reason'],
                'moderated_by' => $actor->getKey(),
                'moderated_at' => now(),
            ]);
            ProductModerationEvent::create([
                'product_id' => $product->getKey(),
                'product_title' => $product->title,
                'actor_id' => $actor->getKey(),
                'actor_name' => $actor->name,
                'action' => 'removed_from_public',
                'reason' => $validated['reason'],
            ]);
            $product->delete();
            AdminActivityLog::record($actor, 'product.removed_from_public', 'product', $product->getKey(), $product->title, $validated['reason']);
            $product->loadMissing('seller');
            if ($product->seller) {
                $product->seller->notify(MarketplaceActivityNotification::forProductModerated($product, $actor, 'removed_from_public'));
            }

            $this->notifyProductReporters($product, $actor, 'removed_from_public');
        });

        return back()->with('success', 'Postingan disembunyikan dari katalog. Riwayat produk tetap tersedia untuk Admin.');
    }

    public function confirmPermanentDelete(Product $product): View
    {
        return view('admin.products.confirm-delete', compact('product'));
    }

    public function destroyPermanently(Request $request, Product $product, PermanentDeletionService $deletion): RedirectResponse
    {
        $validated = $request->validate([
            'confirmation' => ['required', Rule::in([$product->title])],
            'reason' => ['required', 'string', 'min:10', 'max:1500'],
        ]);

        try {
            $deletion->deleteProduct($product, $request->user(), $validated['reason']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['confirmation' => $exception->getMessage()]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk dihapus permanen setelah pemeriksaan; catatan moderasi dan log tetap tersimpan.');
    }

    private function notifyProductReporters(Product $product, User $actor, string $action): void
    {
        Feedback::query()
            ->where('product_id', $product->getKey())
            ->where('type', FeedbackType::ProductReport->value)
            ->with('user')
            ->get()
            ->unique('user_id')
            ->each(function (Feedback $feedback) use ($product, $actor, $action): void {
                if ($feedback->user && $feedback->user->is_active) {
                    $feedback->user->notify(MarketplaceActivityNotification::forReportedProductAction($feedback, $product, $actor, $action));
                }
            });
    }
}
