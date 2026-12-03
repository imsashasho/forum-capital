<?php

namespace App\Modules\Users\Filament\Resources;

use App\Modules\Users\Filament\Resources\UserResource\Pages;
use App\Modules\Users\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'System';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.users');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessAdminOnlyCms() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('roles');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label(__('admin.users.name'))->required()->maxLength(255),
            Forms\Components\TextInput::make('email')->label(__('admin.users.email'))->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('password')
                ->label(__('admin.users.password'))
                ->password()
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create')
                ->maxLength(255),
            Forms\Components\Toggle::make('is_admin')->label(__('admin.users.admin_access'))->default(false),
            Forms\Components\Select::make('roles')
                ->label(__('admin.users.roles'))
                ->multiple()
                ->relationship('roles', 'name')
                ->preload()
                ->options(Role::query()->pluck('name', 'id')->all()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('admin.users.name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label(__('admin.users.email'))->searchable()->sortable(),
                Tables\Columns\IconColumn::make('is_admin')->boolean()->label(__('admin.users.admin')),
                Tables\Columns\TextColumn::make('roles.name')->label(__('admin.users.roles'))->badge(),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.shared.created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label(__('admin.shared.edit')),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
