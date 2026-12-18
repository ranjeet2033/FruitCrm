<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnforceSessionTimeout;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\SetUserLocale;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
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
            ->sidebarCollapsibleOnDesktop()
            ->sidebarFullyCollapsibleOnDesktop()
            ->brandName(fn (): string => __('app.app_name'))
            ->font('Noto Sans', url: '/css/noto-fonts.css', provider: LocalFontProvider::class)
            ->colors([
                'primary' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.topbar-controls'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => new \Illuminate\Support\HtmlString('<style>
                    .fi-page input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]):not(.fi-input),
                    .fi-page select:not(.fi-select-input),
                    .fi-page textarea:not(.fi-textarea) {
                        background-color: #fff;
                        color: #0f172a;
                        border: 1px solid #cbd5e1;
                        border-radius: 0.5rem;
                        padding: 0.5rem 0.75rem;
                        min-height: 2.5rem;
                        font-size: 0.9375rem;
                        box-shadow: 0 1px 2px rgba(15,23,42,.04);
                    }
                    .dark .fi-page input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]):not(.fi-input),
                    .dark .fi-page select:not(.fi-select-input),
                    .dark .fi-page textarea:not(.fi-textarea) {
                        background-color: #0f172a;
                        color: #f1f5f9;
                        border-color: #334155;
                    }
                </style>'),
            )
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
                SetUserLocale::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnforceSessionTimeout::class,
                EnsurePasswordChanged::class,
            ]);
    }
}
