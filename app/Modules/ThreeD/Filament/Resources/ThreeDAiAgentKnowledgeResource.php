<?php

namespace App\Modules\ThreeD\Filament\Resources;

use App\Modules\ThreeD\Enums\AiKnowledgeCategory;
use App\Modules\ThreeD\Filament\Resources\ThreeDAiAgentKnowledgeResource\Pages;
use App\Modules\ThreeD\Models\ThreeDAiAgentKnowledgeEntry;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ThreeDAiAgentKnowledgeResource extends Resource
{
    protected static ?string $model = ThreeDAiAgentKnowledgeEntry::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = '3D';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.three_d.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.three_d.ai.knowledge.title');
    }

    public static function getModelLabel(): string
    {
        return __('admin.three_d.ai.knowledge.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessAdminOnlyCms() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['translations']);
    }

    public static function form(Form $form): Form
    {
        $schemaByLocale = [];

        foreach (app_supported_locales() as $locale) {
            $schemaByLocale[$locale] = [
                Forms\Components\TextInput::make("translations.{$locale}.question_examples")
                    ->label(__('admin.three_d.ai.knowledge.question_examples'))
                    ->helperText(__('admin.three_d.ai.knowledge.question_examples_help'))
                    ->maxLength(255),
                Forms\Components\Textarea::make("translations.{$locale}.answer")
                    ->label(__('admin.three_d.ai.knowledge.answer'))
                    ->rows(4)
                    ->maxLength(2000),
            ];
        }

        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\TextInput::make('topic')
                    ->label(__('admin.three_d.ai.knowledge.topic'))
                    ->helperText(__('admin.three_d.ai.knowledge.topic_help'))
                    ->required()
                    ->maxLength(120)
                    ->unique(ignoreRecord: true)
                    ->alphaDash(),
                Forms\Components\Select::make('category')
                    ->label(__('admin.three_d.ai.knowledge.category'))
                    ->options(AiKnowledgeCategory::options())
                    ->required()
                    ->native(false),
                Forms\Components\Toggle::make('always_escalate')
                    ->label(__('admin.three_d.ai.knowledge.always_escalate'))
                    ->helperText(__('admin.three_d.ai.knowledge.always_escalate_help')),
                Forms\Components\Toggle::make('is_active')
                    ->label(__('admin.shared.active'))
                    ->default(true),
                Forms\Components\TextInput::make('sort_order')
                    ->label(__('admin.three_d.ai.knowledge.sort_order'))
                    ->numeric()
                    ->default(0),
            ])->columns(2),
            TranslatableTabs::make($schemaByLocale, __('admin.three_d.ai.knowledge.answers')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('topic')->label(__('admin.three_d.ai.knowledge.topic'))->searchable(),
                Tables\Columns\TextColumn::make('category')
                    ->label(__('admin.three_d.ai.knowledge.category'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AiKnowledgeCategory::options()[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('answer_preview')
                    ->label(__('admin.three_d.ai.knowledge.answer'))
                    ->getStateUsing(fn (ThreeDAiAgentKnowledgeEntry $record): string => (string) optional($record->translation())->answer)
                    ->limit(60)
                    ->placeholder(__('admin.three_d.ai.knowledge.answer_missing')),
                Tables\Columns\IconColumn::make('always_escalate')
                    ->label(__('admin.three_d.ai.knowledge.always_escalate'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('admin.shared.active'))
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')->options(AiKnowledgeCategory::options()),
                Tables\Filters\TernaryFilter::make('is_active')->label(__('admin.shared.active')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                ...((auth()->user()?->canDeleteContentCms() ?? false)
                    ? [Tables\Actions\DeleteBulkAction::make()]
                    : []),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListThreeDAiAgentKnowledgeEntries::route('/'),
            'create' => Pages\CreateThreeDAiAgentKnowledgeEntry::route('/create'),
            'edit' => Pages\EditThreeDAiAgentKnowledgeEntry::route('/{record}/edit'),
        ];
    }
}
