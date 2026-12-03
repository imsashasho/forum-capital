<?php

namespace App\Modules\Pages\Enums;

enum PageType: string
{
    case System = 'system';
    case Custom = 'custom';

    public static function options(): array
    {
        return [
            self::System->value => __('admin.pages.type_options.system'),
            self::Custom->value => __('admin.pages.type_options.custom'),
        ];
    }
}
