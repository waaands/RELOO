<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

class Message extends Model
{
    protected $fillable = ['conversation_id', 'sender_id', 'type', 'product_id', 'product_name_snapshot', 'body', 'image_path', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /**
     * Chat timestamps are stored in UTC so they stay consistent for every
     * timezone. They are converted exactly once, at render time, to WIB.
     */
    public function freshTimestamp()
    {
        return Date::now()->utc();
    }

    protected function asDateTime($value)
    {
        if (is_string($value)) {
            $date = Date::createFromFormat($this->getDateFormat(), $value, 'UTC');

            if ($date !== false && $date !== null) {
                return $date;
            }

            try {
                return Date::parse($value, 'UTC')->utc();
            } catch (\Throwable) {
                // Fall back to the framework parser below for unusual values.
            }
        }

        if ($value instanceof DateTimeInterface) {
            return Date::instance($value)->utc();
        }

        return parent::asDateTime($value);
    }

    public function createdAtInDisplayTimezone(): ?Carbon
    {
        return $this->created_at?->copy()->setTimezone(config('app.display_timezone', 'Asia/Jakarta'));
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
