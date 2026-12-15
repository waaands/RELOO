<?php

namespace App\Http\Controllers;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Models\Feedback;
use App\Models\FeedbackAttachment;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $feedbacks = Feedback::query()
            ->where('user_id', $request->user()->getKey())
            ->with(['product' => fn ($query) => $query->withTrashed()])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('feedback.index', compact('feedbacks'));
    }

    public function create(Request $request): View
    {
        $type = $this->normalizeType($request->query('type'));
        if ($type === FeedbackType::ProductReport->value) {
            $type = FeedbackType::Suggestion->value;
        }
        $product = null;
        if ($request->filled('product_id')) {
            $product = Product::withTrashed()->find($request->integer('product_id'));
        }

        return view('feedback.create', [
            'type' => $type,
            'product' => $product,
            'productReportCategories' => $this->productReportCategories(),
            'feedbackTypes' => array_values(array_filter(
                FeedbackType::cases(),
                fn (FeedbackType $feedbackType): bool => ! $feedbackType->isMessageReport()
                    && $feedbackType !== FeedbackType::ProductReport,
            )),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $type = FeedbackType::tryFrom((string) $request->input('type'));
        abort_unless($type, 422);
        abort_if($type->isMessageReport(), 422);

        $rules = [
            'type' => ['required', Rule::enum(FeedbackType::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:4000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];

        if ($type === FeedbackType::ProductReport) {
            $rules['product_id'] = ['required', 'integer', Rule::exists('products', 'id')];
            $rules['category'] = ['required', 'string', Rule::in($this->productReportCategories())];
        } else {
            $rules['product_id'] = ['prohibited'];
            $rules['category'] = ['prohibited'];
        }

        $validated = $request->validate($rules);

        $storedPath = null;
        $disk = 'local';
        try {
            DB::transaction(function () use ($request, $validated, $type, $disk, &$storedPath): void {
                $feedback = Feedback::create([
                    'user_id' => $request->user()->getKey(),
                    'type' => $type,
                    'product_id' => $type === FeedbackType::ProductReport ? (int) $validated['product_id'] : null,
                    'category' => $type === FeedbackType::ProductReport ? $validated['category'] : null,
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'status' => FeedbackStatus::Pending,
                ]);

                if ($request->hasFile('attachment')) {
                    $file = $request->file('attachment');
                    $storedPath = $file->store('feedback-attachments', $disk);
                    FeedbackAttachment::create([
                        'feedback_id' => $feedback->getKey(),
                        'disk' => $disk,
                        'path' => $storedPath,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk($disk)->delete($storedPath);
            }
            throw $exception;
        }

        return redirect()->route('feedback.index')->with('success', 'Laporan/masukan berhasil dikirim.');
    }

    public function show(Request $request, Feedback $feedback): View
    {
        abort_unless((int) $feedback->user_id === (int) $request->user()->getKey(), 403);

        $feedback->load(['product' => fn ($query) => $query->withTrashed(), 'attachments', 'handlingLogs.actor', 'handler']);

        return view('feedback.show', compact('feedback'));
    }

    public function attachment(Request $request, Feedback $feedback, FeedbackAttachment $attachment): StreamedResponse
    {
        abort_unless((int) $feedback->user_id === (int) $request->user()->getKey(), 403);
        abort_unless((int) $attachment->feedback_id === (int) $feedback->getKey(), 404);

        $disk = $attachment->disk ?: 'local';
        abort_unless(Storage::disk($disk)->exists($attachment->path), 404);

        return Storage::disk($disk)->response($attachment->path, $attachment->original_name);
    }

    private function normalizeType(mixed $type): string
    {
        $value = is_string($type) ? $type : '';

        return in_array($value, array_column(FeedbackType::cases(), 'value'), true) ? $value : FeedbackType::Suggestion->value;
    }

    /** @return list<string> */
    private function productReportCategories(): array
    {
        return [
            'Penipuan / indikasi penipuan',
            'Produk terlarang',
            'Informasi palsu / menyesatkan',
            'Konten tidak pantas',
            'Pelanggaran aturan marketplace',
            'Lainnya',
        ];
    }
}
