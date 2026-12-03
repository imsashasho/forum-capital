<?php

namespace App\Modules\Shared\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case Hidden = 'hidden';
    case Published = 'published';
    case Scheduled = 'scheduled';

    public static function options(): array
    {
        return [
            self::Draft->value => __('admin.status.draft'),
            self::Hidden->value => __('admin.status.hidden'),
            self::Published->value => __('admin.status.published'),
            self::Scheduled->value => __('admin.status.scheduled'),
        ];
    }
}
