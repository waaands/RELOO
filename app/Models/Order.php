<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Order extends Model
{
    protected $fillable = ['order_number', 'buyer_id', 'seller_id', 'meeting_point_id', 'meeting_point_name', 'meeting_point_detail', 'meeting_note', 'status', 'payment_method', 'subtotal', 'total', 'confirmed_at', 'ready_at', 'completed_at', 'cancelled_at', 'cancellation_reason'];

    protected $attributes = ['status' => 'pending_confirmation', 'payment_method' => 'cod'];

    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'confirmed_at' => 'datetime', 'ready_at' => 'datetime', 'completed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function meetingPoint(): BelongsTo
    {
        return $this->belongsTo(MeetingPoint::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function involves(User $user): bool
    {
        return $this->buyer_id === $user->getKey() || $this->seller_id === $user->getKey();
    }

    /** @return list<array{status: OrderStatus, at: Carbon, reason: ?string}> */
    public function statusHistory(): array
    {
        $history = [['status' => OrderStatus::PendingConfirmation, 'at' => $this->created_at, 'reason' => null]];
        $milestones = [
            [OrderStatus::Confirmed, $this->confirmed_at, null],
            [OrderStatus::ReadyForHandover, $this->ready_at, null],
            [OrderStatus::Completed, $this->completed_at, null],
            [OrderStatus::Cancelled, $this->cancelled_at, $this->cancellation_reason],
        ];

        foreach ($milestones as [$status, $at, $reason]) {
            if ($at) {
                $history[] = ['status' => $status, 'at' => $at, 'reason' => $reason];
            }
        }

        if (! collect($history)->contains(fn (array $event): bool => $event['status'] === $this->status)) {
            $history[] = ['status' => $this->status, 'at' => $this->updated_at ?? $this->created_at, 'reason' => null];
        }

        usort($history, function (array $first, array $second): int {
            $timeOrder = $first['at']->getTimestamp() <=> $second['at']->getTimestamp();

            return $timeOrder ?: array_search($first['status'], OrderStatus::cases(), true) <=> array_search($second['status'], OrderStatus::cases(), true);
        });

        return $history;
    }
}
