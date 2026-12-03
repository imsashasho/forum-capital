<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Site Admin CMS')
            ->colors([
                'primary' => Color::Amber,
            ])
            // Плашка «Зберігаю…» / «Є незбережені зміни» на сторінках
            // створення та редагування записів: там кнопку малює сам Filament,
            // тож поруч із нею нічого не вставиш.
            ->renderHook(
                PanelsRenderHook::PAGE_END,
                fn (): View => view('filament.form-status'),
                // Мітку віддає SaveNotificationSupport::getRenderHookScopes().
                scopes: 'admin.form-page',
            )
            // Без scopes — діє на всій панелі: доповнює «зайнятість» Livewire-
            // компонента (напр. драг-реордер галереї), якої сам Filament не
            // покриває, щоб кнопки дій (disabled + вбудований спінер)
            // реагували на неї так само, як на звичайне збереження форми.
            // Подробиці — у самому файлі.
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.commit-processing-bridge'),
            )
            ->discoverResources(in: app_path('Modules'), for: 'App\\Modules')
            ->discoverPages(in: app_path('Modules'), for: 'App\\Modules')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
