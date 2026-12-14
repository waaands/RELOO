<?php

namespace App\Services;

use App\Models\AccountDeletionFileCleanup;
use Illuminate\Support\Facades\Storage;

class AccountDeletionFileCleanupService
{
    public function process(int $limit = 100): int
    {
        $items = AccountDeletionFileCleanup::query()
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($items as $item) {
            $item->update(['status' => 'processing', 'attempts' => $item->attempts + 1]);
            try {
                $disk = Storage::disk($item->disk);
                if ($disk->exists($item->path)) {
                    $disk->delete($item->path);
                }
                $item->update(['status' => 'completed', 'processed_at' => now(), 'last_error' => null]);
            } catch (\Throwable $exception) {
                $item->update(['status' => 'failed', 'last_error' => $exception->getMessage()]);
            }
        }

        return $items->count();
    }
}
