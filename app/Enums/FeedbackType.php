<?php

namespace App\Enums;

enum FeedbackType: string
{
    case ProductReport = 'product_report';
    case MessageReport = 'message_report';
    case Suggestion = 'suggestion';
    case Criticism = 'criticism';
    case Bug = 'bug';

    public function label(): string
    {
        return match ($this) {
            self::ProductReport => 'Laporan Produk',
            self::MessageReport => 'Laporan Pesan Chat',
            self::Suggestion => 'Saran',
            self::Criticism => 'Kritik',
            self::Bug => 'Bug',
        };
    }

    public function isProductReport(): bool
    {
        return $this === self::ProductReport;
    }

    public function isMessageReport(): bool
    {
        return $this === self::MessageReport;
    }
}
