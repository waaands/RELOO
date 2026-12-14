<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Feedback;
use App\Models\FeedbackAttachment;
use App\Models\FeedbackHandlingLog;
use App\Notifications\MarketplaceActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(FeedbackType::class)],
            'status' => ['nullable', Rule::enum(FeedbackStatus::class)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $feedbacks = Feedback::query()
            ->with(['user', 'product' => fn ($query) => $query->withTrashed()])
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.feedback.index', [
            'feedbacks' => $feedbacks,
            'filters' => $filters,
            'types' => FeedbackType::cases(),
            'statuses' => FeedbackStatus::cases(),
        ]);
    }

    public function show(Feedback $feedback): View
    {
        $feedback->load(['user', 'reportedMessageSender', 'product' => fn ($query) => $query->withTrashed()->with(['seller', 'category', 'images', 'moderationEvents']), 'attachments', 'handlingLogs.actor', 'handler']);

        return view('admin.feedback.show', [
            'feedback' => $feedback,
            'statuses' => FeedbackStatus::cases(),
        ]);
    }

    public function attachment(Feedback $feedback, FeedbackAttachment $attachment): StreamedResponse
    {
        abort_unless((int) $attachment->feedback_id === (int) $feedback->getKey(), 404);

        $disk = $attachment->disk ?: 'local';
        abort_unless(Storage::disk($disk)->exists($attachment->path), 404);

        return Storage::disk($disk)->response($attachment->path, $attachment->original_name);
    }

    public function reportedImage(Feedback $feedback): StreamedResponse
    {
        abort_unless($feedback->type === FeedbackType::MessageReport && $feedback->reported_message_image_path, 404);

        $path = $feedback->reported_message_image_path;
        $disk = Storage::disk('local')->exists($path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path);
    }

    public function update(Request $request, Feedback $feedback): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(FeedbackStatus::class)],
            'admin_response' => ['required', 'string', 'min:5', 'max:4000'],
        ]);

        $admin = $request->user();

        DB::transaction(function () use ($feedback, $validated, $admin): void {
            $locked = Feedback::query()->lockForUpdate()->findOrFail($feedback->getKey());
            $from = $locked->status;
            $to = FeedbackStatus::from($validated['status']);
            $changed = $from !== $to || $locked->admin_response !== $validated['admin_response'];

            $locked->update([
                'status' => $to,
                'admin_response' => $validated['admin_response'],
                'handled_by' => $admin->getKey(),
                'handled_at' => now(),
            ]);

            // Jangan membuat log/notifikasi ganda saat admin menyimpan ulang nilai yang sama.
            if (! $changed) {
                return;
            }

            FeedbackHandlingLog::create([
                'feedback_id' => $locked->getKey(),
                'actor_id' => $admin->getKey(),
                'actor_name' => $admin->name,
                'from_status' => $from?->value,
                'to_status' => $to->value,
                'response' => $validated['admin_response'],
            ]);

            AdminActivityLog::record($admin, 'feedback.handled', 'feedback', $locked->getKey(), $locked->title, $validated['admin_response']);

            $locked->load('user');
            if ($locked->user) {
                $locked->user->notify(MarketplaceActivityNotification::forFeedbackHandled($locked, $admin));
            }
        });

        return back()->with('success', 'Status dan tanggapan laporan berhasil disimpan.');
    }
}
