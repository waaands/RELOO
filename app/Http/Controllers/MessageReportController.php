<?php

namespace App\Http\Controllers;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Models\Conversation;
use App\Models\Feedback;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MessageReportController extends Controller
{
    public function create(Request $request, Conversation $conversation, Message $message): View
    {
        [$conversation, $message, $reportedUser] = $this->reportableMessage($request, $conversation, $message);

        return view('conversations.report-message', [
            'conversation' => $conversation,
            'message' => $message,
            'reportedUser' => $reportedUser,
            'reasons' => $this->reasons(),
        ]);
    }

    public function store(Request $request, Conversation $conversation, Message $message): RedirectResponse
    {
        [$conversation, $message, $reportedUser] = $this->reportableMessage($request, $conversation, $message);

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in($this->reasons())],
            'description' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        Feedback::create([
            'user_id' => $request->user()->getKey(),
            'type' => FeedbackType::MessageReport,
            'product_id' => $conversation->product_id,
            'reported_message_id' => $message->getKey(),
            'reported_conversation_id' => $conversation->getKey(),
            'reported_message_sender_id' => $message->sender_id,
            'reported_message_sender_name' => $reportedUser?->name,
            'reported_message_sender_email' => $reportedUser?->email,
            'reported_message_type' => $message->type ?? 'text',
            'reported_message_body' => $message->body,
            'reported_message_image_path' => $message->image_path,
            'reported_message_sent_at' => $message->createdAtInDisplayTimezone(),
            'reported_conversation_product_title' => $conversation->product?->title ?? $conversation->product_name_snapshot,
            'category' => $validated['category'],
            'title' => mb_substr('Laporan pesan dari '.($reportedUser?->name ?? 'Akun Tidak Ditemukan'), 0, 150),
            'description' => $validated['description'],
            'status' => FeedbackStatus::Pending,
        ]);

        return redirect()->route('feedback.index')->with('success', 'Laporan pesan chat berhasil dikirim.');
    }

    /**
     * @return array{0: Conversation, 1: Message, 2: ?User}
     */
    private function reportableMessage(Request $request, Conversation $conversation, Message $message): array
    {
        $conversation = Conversation::query()
            ->involving($request->user())
            ->with(['product'])
            ->whereKey($conversation->getKey())
            ->firstOrFail();

        abort_unless((int) $message->conversation_id === (int) $conversation->getKey(), 404);

        $reportedUser = User::query()->find($message->sender_id);
        abort_if($reportedUser && $reportedUser->is($request->user()), 403, 'Anda tidak dapat melaporkan pesan sendiri.');

        return [$conversation, $message, $reportedUser];
    }

    /** @return list<string> */
    private function reasons(): array
    {
        return [
            'Pelecehan / ancaman',
            'Spam / penipuan',
            'Konten tidak pantas',
            'Ujaran kebencian',
            'Berbagi informasi pribadi',
            'Lainnya',
        ];
    }
}
