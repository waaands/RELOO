<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminActivityLog extends Model
{
    protected $fillable = ['actor_id', 'actor_name', 'actor_email', 'action', 'target_type', 'target_id', 'target_label', 'reason'];

    public static function record(User $actor, string $action, string $targetType, ?int $targetId, ?string $targetLabel = null, ?string $reason = null): self
    {
        return static::create([
            'actor_id' => $actor->getKey(),
            'actor_name' => $actor->name,
            'actor_email' => $actor->email,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_label' => $targetLabel,
            'reason' => $reason,
        ]);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function targetLabelForDisplay(): string
    {
        if ($this->target_type === 'user' && $this->target_id) {
            $target = User::query()->find($this->target_id);

            if (! $target || ! $target->is_active) {
                return 'Akun Tidak Ditemukan';
            }
        }

        return $this->target_label ?? $this->target_type.' #'.$this->target_id;
    }

    public function actorNameForDisplay(): string
    {
        $actor = $this->actor;

        return ! $actor || ! $actor->is_active ? 'Akun Tidak Ditemukan' : $this->actor_name;
    }

    public function actorEmailForDisplay(): ?string
    {
        $actor = $this->actor;

        return ! $actor || ! $actor->is_active ? null : $this->actor_email;
    }
}
