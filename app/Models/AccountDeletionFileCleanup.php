<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountDeletionFileCleanup extends Model
{
    protected $fillable = [
        'user_id', 'product_id', 'disk', 'path', 'status', 'attempts',
        'last_error', 'queued_at', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'queued_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
