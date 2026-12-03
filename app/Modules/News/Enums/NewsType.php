<?php

namespace App\Modules\News\Enums;

enum NewsType: string
{
    case News = 'news';
    case Promotions = 'promotions';

    public static function options(): array
    {
        return [
            self::News->value => 'Новина',
            self::Promotions->value => 'Акція',
        ];
    }

    public static function labelFor(?string $type): string
    {
        return match ($type) {
            self::Promotions->value, 'promotion' => 'Акція',
            default => 'Новина',
        };
    }
}
