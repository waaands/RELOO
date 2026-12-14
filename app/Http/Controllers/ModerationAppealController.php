<?php

namespace App\Http\Controllers;

use App\Enums\AppealStatus;
use App\Enums\ProductStatus;
use App\Models\ModerationAppeal;
use App\Models\Product;
use App\Models\ProductModerationEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ModerationAppealController extends Controller
{
    public function create(Request $request, Product $product): View
    {
        abort_unless((int) $product->user_id === (int) $request->user()->getKey(), 403);

        $event = $this->latestModeratableEvent($product);
        abort_unless($event, 404, 'Tidak ada keputusan moderasi yang dapat diajukan banding.');

        $existing = ModerationAppeal::query()
            ->where('product_moderation_event_id', $event->getKey())
            ->where('user_id', $request->user()->getKey())
            ->first();

        return view('feedback.appeal-create', [
            'product' => $product,
            'event' => $event,
            'existingAppeal' => $existing,
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless((int) $product->user_id === (int) $request->user()->getKey(), 403);

        $validated = $request->validate([
            'product_moderation_event_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:4000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $storedPath = null;
        $disk = 'local';

        try {
            DB::transaction(function () use ($request, $product, $validated, $disk, &$storedPath): ModerationAppeal {
                $lockedProduct = Product::withTrashed()->lockForUpdate()->findOrFail($product->getKey());
                abort_unless((int) $lockedProduct->user_id === (int) $request->user()->getKey(), 403);

                if (! $lockedProduct->trashed() && $lockedProduct->status === ProductStatus::Active) {
                    throw ValidationException::withMessages(['reason' => 'Produk ini sudah aktif dan tidak memerlukan banding.']);
                }

                $event = ProductModerationEvent::query()
                    ->whereKey($validated['product_moderation_event_id'])
                    ->where('product_id', $lockedProduct->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($event->action, $this->appealableActions(), true)) {
                    throw ValidationException::withMessages(['reason' => 'Keputusan moderasi ini tidak dapat diajukan banding.']);
                }

                $exists = ModerationAppeal::query()
                    ->where('product_moderation_event_id', $event->getKey())
                    ->where('user_id', $request->user()->getKey())
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages(['reason' => 'Banding untuk keputusan moderasi ini sudah pernah diajukan.']);
                }

                $data = [
                    'product_id' => $lockedProduct->getKey(),
                    'product_moderation_event_id' => $event->getKey(),
                    'user_id' => $request->user()->getKey(),
                    'reason' => $validated['reason'],
                    'status' => AppealStatus::Pending,
                ];

                if ($request->hasFile('evidence')) {
                    $file = $request->file('evidence');
                    $storedPath = $file->store('moderation-appeals', $disk);
                    $data['evidence_disk'] = $disk;
                    $data['evidence_path'] = $storedPath;
                    $data['evidence_original_name'] = $file->getClientOriginalName();
                }

                return ModerationAppeal::create($data);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($storedPath) {
                Storage::disk($disk)->delete($storedPath);
            }
            throw ValidationException::withMessages([
                'reason' => 'Banding untuk keputusan moderasi ini sudah pernah diajukan.',
            ]);
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk($disk)->delete($storedPath);
            }
            throw $exception;
        }

        return redirect()->route('my-products.index')->with('success', 'Banding moderasi berhasil dikirim dan menunggu peninjauan Admin.');
    }

    public function evidence(Request $request, ModerationAppeal $appeal): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless((int) $appeal->user_id === (int) $request->user()->getKey(), 403);
        abort_unless($appeal->evidence_path, 404);

        $disk = $appeal->evidence_disk ?: 'local';
        abort_unless(Storage::disk($disk)->exists($appeal->evidence_path), 404);

        return Storage::disk($disk)->response($appeal->evidence_path, $appeal->evidence_original_name);
    }

    private function latestModeratableEvent(Product $product): ?ProductModerationEvent
    {
        if (! $product->trashed() && $product->status === ProductStatus::Active) {
            return null;
        }

        return ProductModerationEvent::query()
            ->where('product_id', $product->getKey())
            ->whereIn('action', $this->appealableActions())
            ->latest()
            ->first();
    }

    /** @return list<string> */
    private function appealableActions(): array
    {
        return ['hidden', 'deactivated', 'removed_from_public'];
    }
}
