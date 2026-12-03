<?php

namespace App\Modules\Shared\Support\Seo;

use Filament\Forms;

class SeoTranslationFields
{
    public static function make(string $prefix, string $operation = 'create'): array
    {
        $seoTitleField = Forms\Components\TextInput::make("$prefix.seo_title")
            ->label(__('admin.shared.seo_title'));

        return [
            $seoTitleField,
            Forms\Components\Textarea::make("$prefix.seo_description")
                ->label(__('admin.shared.seo_description'))
                ->rows(3),
            Forms\Components\TextInput::make("$prefix.canonical")
                ->label(__('admin.shared.canonical'))
                ->url()
                ->live(onBlur: true),
            Forms\Components\Select::make("$prefix.robots")->options([
                'index,follow' => 'index,follow',
                'noindex,follow' => 'noindex,follow',
                'noindex,nofollow' => 'noindex,nofollow',
            ])
                ->label(__('admin.shared.robots'))
                ->default('index,follow')
                ->live(onBlur: true),
        ];
    }
}
