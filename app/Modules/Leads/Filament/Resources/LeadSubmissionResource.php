<?php

namespace App\Modules\Leads\Filament\Resources;

use App\Modules\Leads\Filament\Resources\LeadSubmissionResource\Pages;
use App\Modules\Leads\Models\LeadSubmission;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\Schema;

class LeadSubmissionResource extends Resource
{
    protected static ?string $model = LeadSubmission::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';

    protected static ?string $navigationGroup = 'Forms';

    protected static ?string $navigationLabel = 'Form submissions';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return parent::shouldRegisterNavigation() && static::leadSubmissionsTableExists();
    }

    public static function canAccess(): bool
    {
        return static::leadSubmissionsTableExists()
            && (auth()->user()?->canAccessLeadSubmissionsCms() ?? false);
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.shared.id'))->sortable(),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.shared.created_at'))->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('form_name')->label(__('admin.leads.form'))->searchable(),
                Tables\Columns\TextColumn::make('source')->label(__('admin.leads.source'))->badge()->searchable(),
                Tables\Columns\TextColumn::make('name')->label(__('admin.leads.name'))->searchable(),
                Tables\Columns\TextColumn::make('phone')->label(__('admin.leads.phone'))->searchable(),
                Tables\Columns\TextColumn::make('payload.reason')
                    ->label(__('admin.leads.reason'))
                    ->badge()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('channel')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'email' => 'Email',
                        'devbase_crm' => __('admin.settings.fields.lead_channel_devbase_crm'),
                        'custom_crm' => __('admin.settings.fields.lead_channel_custom_crm'),
                        'g_plus' => __('admin.settings.fields.lead_channel_g_plus'),
                        'leadconnectorhq' => __('admin.settings.fields.lead_channel_leadconnectorhq'),
                        default => (string) $state,
                    }),
                Tables\Columns\IconColumn::make('is_sent')->label(__('admin.leads.sent'))->boolean(),
                Tables\Columns\TextColumn::make('error_text')
                    ->label(__('admin.leads.error'))
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_sent')->label(__('admin.leads.sent')),
                Tables\Filters\SelectFilter::make('channel')->options([
                    'email' => 'Email',
                    'devbase_crm' => __('admin.settings.fields.lead_channel_devbase_crm'),
                    'custom_crm' => __('admin.settings.fields.lead_channel_custom_crm'),
                    'g_plus' => __('admin.settings.fields.lead_channel_g_plus'),
                    'leadconnectorhq' => __('admin.settings.fields.lead_channel_leadconnectorhq'),
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('details')
                    ->label(__('admin.leads.details'))
                    ->icon('heroicon-o-chevron-right')
                    ->fillForm(fn (LeadSubmission $record): array => [
                        'created_at' => optional($record->created_at)?->toDateTimeString(),
                        'form_name' => $record->form_name,
                        'source' => $record->source,
                        'name' => $record->name,
                        'phone' => $record->phone,
                        'email' => $record->email,
                        'reason' => data_get($record->payload, 'reason'),
                        'channel' => $record->channel,
                        'is_sent' => $record->is_sent ? 'yes' : 'no',
                        'destination' => self::prettyJson($record->destination),
                        'error_text' => $record->error_text,
                        'payload' => self::prettyJson($record->payload),
                    ])
                    ->modalWidth(MaxWidth::Screen)
                    ->form([
                        Forms\Components\Section::make(__('admin.leads.details'))
                            ->description(__('admin.leads.details_help'))
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Placeholder::make('created_at')
                                        ->label(__('admin.shared.created_at'))
                                        ->content(fn (LeadSubmission $record): string => optional($record->created_at)?->format('d.m.Y H:i:s') ?? '—'),
                                    Forms\Components\Placeholder::make('form_name')
                                        ->label(__('admin.leads.form'))
                                        ->content(fn (LeadSubmission $record): string => (string) $record->form_name),
                                    Forms\Components\Placeholder::make('source')
                                        ->label(__('admin.leads.source'))
                                        ->content(fn (LeadSubmission $record): string => (string) $record->source),
                                    Forms\Components\Placeholder::make('channel')
                                        ->label(__('admin.leads.channel'))
                                        ->content(fn (LeadSubmission $record): string => (string) $record->channel),
                                    Forms\Components\Placeholder::make('is_sent')
                                        ->label(__('admin.leads.sent'))
                                        ->content(fn (LeadSubmission $record): string => $record->is_sent ? __('admin.shared.active') : __('admin.shared.inactive')),
                                    Forms\Components\Placeholder::make('email')
                                        ->label(__('admin.leads.email'))
                                        ->content(fn (LeadSubmission $record): string => filled($record->email) ? (string) $record->email : '—'),
                                ]),
                            ]),
                        Forms\Components\Section::make(__('admin.leads.person'))
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Placeholder::make('name')
                                        ->label(__('admin.leads.name'))
                                        ->content(fn (LeadSubmission $record): string => filled($record->name) ? (string) $record->name : '—'),
                                    Forms\Components\Placeholder::make('phone')
                                        ->label(__('admin.leads.phone'))
                                        ->content(fn (LeadSubmission $record): string => filled($record->phone) ? (string) $record->phone : '—'),
                                ]),
                            ]),
                        Forms\Components\Section::make(__('admin.leads.tracking'))
                            ->schema([
                                Forms\Components\Textarea::make('destination')
                                    ->label(__('admin.leads.destination'))
                                    ->rows(10)
                                    ->disabled()
                                    ->extraInputAttributes(['class' => 'font-mono text-xs leading-5'])
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('payload')
                                    ->label(__('admin.leads.payload'))
                                    ->rows(16)
                                    ->disabled()
                                    ->extraInputAttributes(['class' => 'font-mono text-xs leading-5'])
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('error_text')
                                    ->label(__('admin.leads.error'))
                                    ->rows(4)
                                    ->disabled()
                                    ->extraInputAttributes(['class' => 'font-mono text-xs leading-5'])
                                    ->columnSpanFull(),
                            ])
                            ->columns(1),
                    ])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('admin.translations.close')),
            ])
            ->bulkActions([
                ...((auth()->user()?->hasAdminAccess() ?? false)
                    ? [Tables\Actions\DeleteBulkAction::make()]
                    : []),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeadSubmissions::route('/'),
        ];
    }

    protected static function leadSubmissionsTableExists(): bool
    {
        try {
            return Schema::hasTable((new LeadSubmission())->getTable());
        } catch (\Throwable) {
            return false;
        }
    }

    protected static function prettyJson(mixed $value): string
    {
        if (is_array($value) || is_object($value)) {
            $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            return $json !== false ? $json : '—';
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return '—';
            }

            $decoded = json_decode($trimmed, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

                return $json !== false ? $json : $trimmed;
            }

            return $trimmed;
        }

        return '—';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.forms');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.form_submissions');
    }
}
