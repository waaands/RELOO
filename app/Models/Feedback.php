<?php

namespace App\Models;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feedback extends Model
{
    use HasFactory;

    protected $table = 'feedbacks';

    protected $fillable = [
        'user_id',
        'type',
        'product_id',
        'reported_message_id',
        'reported_conversation_id',
        'reported_message_sender_id',
        'reported_message_sender_name',
        'reported_message_sender_email',
        'reported_message_type',
        'reported_message_body',
        'reported_message_image_path',
        'reported_message_sent_at',
        'reported_conversation_product_title',
        'category',
        'title',
        'description',
        'status',
        'admin_response',
        'handled_by',
        'handled_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => FeedbackType::class,
            'status' => FeedbackStatus::class,
            'handled_at' => 'datetime',
            'reported_message_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function reportedMessageSender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_message_sender_id');
    }

    public function reportedSenderName(): string
    {
        $sender = $this->reportedMessageSender;

        if ($sender) {
            return $sender->name;
        }

        return $this->reported_message_sender_name ?: 'Akun Tidak Ditemukan';
    }

    public function reportedSenderEmail(): ?string
    {
        $sender = $this->reportedMessageSender;

        if ($sender) {
            return $sender->anonymized_at === null ? $sender->email : null;
        }

        return $this->reported_message_sender_email;
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(FeedbackAttachment::class);
    }

    public function handlingLogs(): HasMany
    {
        return $this->hasMany(FeedbackHandlingLog::class)->latest();
    }
}
