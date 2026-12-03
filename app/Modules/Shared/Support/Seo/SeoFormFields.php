<?php

namespace App\Modules\Shared\Support\Seo;

use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

class SeoFormFields
{
    public static function make(string $prefix = 'seo'): Section
    {
        return Section::make('SEO')
            ->schema([
                TextInput::make($prefix . '_title')
                    ->label('SEO title')
                    ->maxLength(255),
                Textarea::make($prefix . '_description')
                    ->label('SEO description')
                    ->rows(3),
                TextInput::make('canonical')
                    ->label('Canonical URL')
                    ->url()
                    ->maxLength(255),
                Select::make('robots')
                    ->options([
                        'index,follow' => 'index,follow',
                        'noindex,follow' => 'noindex,follow',
                        'noindex,nofollow' => 'noindex,nofollow',
                    ])
                    ->default('index,follow'),
                SpatieMediaLibraryFileUpload::make('og_image')
                    ->collection('og_image')
                    ->image()
                    ->label('OG image'),
            ])
            ->columns(2)
            ->collapsed();
    }
}
