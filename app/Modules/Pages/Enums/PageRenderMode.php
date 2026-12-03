<?php

namespace App\Modules\Pages\Enums;

enum PageRenderMode: string
{
    case Builder = 'builder';
    case Template = 'template';
    case Hybrid = 'hybrid';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Builder->value => __('admin.pages.render_mode_options.builder'),
            self::Template->value => __('admin.pages.render_mode_options.template'),
            self::Hybrid->value => __('admin.pages.render_mode_options.hybrid'),
        ];
    }

    public static function fromNullable(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Template;
    }
}
