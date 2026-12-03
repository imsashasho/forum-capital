<?php

namespace App\Modules\Constructions\Enums;

enum ConstructionStage: string
{
    case Building = 'building';
    case Built = 'built';
    case Planned = 'planned';

    public static function options(): array
    {
        return [
            self::Building->value => __('admin.constructions.stage_options.building'),
            self::Built->value => __('admin.constructions.stage_options.built'),
            self::Planned->value => __('admin.constructions.stage_options.planned'),
        ];
    }

    public static function labelFor(?string $stage): string
    {
        return match ($stage) {
            self::Built->value => __('admin.constructions.stage_options.built'),
            self::Planned->value => __('admin.constructions.stage_options.planned'),
            default => __('admin.constructions.stage_options.building'),
        };
    }
}
