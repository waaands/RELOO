<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppealStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\ModerationAppeal;
use App\Notifications\MarketplaceActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ModerationAppealController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(AppealStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $appeals = ModerationAppeal::query()
            ->with(['product' => fn ($q) => $q->withTrashed(), 'user', 'moderationEvent', 'reviewer'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, function ($q, string $search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->whereHas('user', fn ($u) => $u->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                        ->orWhereHas('product', fn ($p) => $p->withTrashed()->where('title', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.feedback.appeals-index', [
            'appeals' => $appeals,
            'filters' => $filters,
            'statuses' => AppealStatus::cases(),
        ]);
    }

    public function show(ModerationAppeal $appeal): View
    {
        $appeal->load(['product' => fn ($q) => $q->withTrashed()->with(['seller', 'category', 'images']), 'user', 'moderationEvent.actor', 'reviewer']);

        return view('admin.feedback.appeal-show', [
            'appeal' => $appeal,
            'statuses' => AppealStatus::cases(),
        ]);
    }

    public function evidence(ModerationAppeal $appeal): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($appeal->evidence_path, 404);

        $disk = $appeal->evidence_disk ?: 'local';
        abort_unless(Storage::disk($disk)->exists($appeal->evidence_path), 404);

        return Storage::disk($disk)->response($appeal->evidence_path, $appeal->evidence_original_name);
    }

    public function update(Request $request, ModerationAppeal $appeal): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([AppealStatus::Accepted->value, AppealStatus::Rejected->value])],
            'admin_response' => ['required', 'string', 'min:5', 'max:4000'],
        ]);

        $admin = $request->user();

        DB::transaction(function () use ($appeal, $validated, $admin): void {
            $locked = ModerationAppeal::query()->lockForUpdate()->with(['user', 'product' => fn ($q) => $q->withTrashed()])->findOrFail($appeal->getKey());

            // Keputusan banding bersifat final agar tidak ada keputusan/notifikasi ganda.
            if ($locked->status !== AppealStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Banding ini sudah diputuskan dan tidak dapat diubah lagi.',
                ]);
            }

            $locked->update([
                'status' => $validated['status'],
                'admin_response' => $validated['admin_response'],
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ]);

            // Saat banding diterima, aktifkan kembali produk yang sebelumnya
            // dinonaktifkan atau disembunyikan oleh Admin melalui moderasi.
            if ($validated['status'] === AppealStatus::Accepted->value
                && $locked->product
                && ! $locked->product->trashed()
                && $locked->product->status !== ProductStatus::Active
                && $locked->product->moderated_by !== null
            ) {
                $locked->product->update([
                    'status' => ProductStatus::Active,
                    'moderation_note' => null,
                    'moderated_by' => null,
                    'moderated_at' => null,
                ]);

                AdminActivityLog::record(
                    $admin,
                    'product.reactivated_via_appeal',
                    'product',
                    $locked->product->getKey(),
                    $locked->product->title,
                    'Produk diaktifkan kembali setelah banding moderasi diterima: '.$locked->admin_response,
                );
            }

            AdminActivityLog::record(
                $admin,
                'appeal.'.($validated['status'] === AppealStatus::Accepted->value ? 'accepted' : 'rejected'),
                'moderation_appeal',
                $locked->getKey(),
                $locked->product?->title,
                $validated['admin_response']
            );

            if ($locked->user) {
                $locked->user->notify(MarketplaceActivityNotification::forAppealDecision($locked, $admin));
            }
        });

        return back()->with('success', 'Keputusan banding berhasil disimpan.');
    }
}
