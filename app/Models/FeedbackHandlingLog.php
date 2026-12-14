<?php

namespace App\Models;

use App\Enums\FeedbackStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackHandlingLog extends Model
{
    protected $fillable = ['feedback_id', 'actor_id', 'actor_name', 'from_status', 'to_status', 'response'];

    protected function casts(): array
    {
        return [
            'from_status' => FeedbackStatus::class,
            'to_status' => FeedbackStatus::class,
        ];
    }

    public function feedback(): BelongsTo
    {
        return $this->belongsTo(Feedback::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
