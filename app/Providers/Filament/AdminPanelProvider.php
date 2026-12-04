<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\CourseEnrollments\CourseEnrollmentResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\OutreachRequests\OutreachRequestResource;
use App\Filament\Support\NavigationGroupIndicator;
use App\Filament\Widgets\StudioStats;
use App\Filament\Widgets\UpcomingSessions;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
            ->path('system_portal')
            ->login(Login::class)
            ->passwordReset()
            ->brandName('Корни — панель студии')
            ->favicon(asset('images/logo.png'))
            ->colors([
                'primary' => Color::Violet,
            ])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => '<link rel="stylesheet" href="'.e(asset('css/admin-calendar.css')).'">')
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => '<link rel="stylesheet" href="'.e(asset('css/admin-navigation-badges.css')).'">')
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => '<link rel="stylesheet" href="'.e(asset('css/admin-grouped-requests.css')).'">')
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => '<link rel="stylesheet" href="'.e(asset('css/admin-sidebar.css')).'">')
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => '<link rel="stylesheet" href="'.e(asset('css/admin-mobile.css')).'">')
            ->renderHook(PanelsRenderHook::SIDEBAR_LOGO_AFTER, fn (): string => view('filament.sidebar-mobile-close')->render())
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn (): string => '<script src="'.e(asset('js/admin-calendar.js')).'" defer></script>')
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn (): string => '<script src="'.e(asset('js/admin-sidebar-scroll-lock.js')).'" defer data-navigate-once></script>')
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn (): string => view('filament.auth.forgot-password-link')->render())
            ->navigationGroups([
                NavigationGroup::make('Блок курсы')
                    ->extraSidebarAttributes(fn (): array => NavigationGroupIndicator::attributes([
                        CourseEnrollmentResource::class,
                    ])),
                NavigationGroup::make('Магазин')
                    ->extraSidebarAttributes(fn (): array => NavigationGroupIndicator::attributes([
                        OrderResource::class,
                    ])),
                NavigationGroup::make('Заявки')
                    ->extraSidebarAttributes(fn (): array => NavigationGroupIndicator::attributes([
                        BookingResource::class,
                        OutreachRequestResource::class,
                    ])),
                NavigationGroup::make('Настройки'),
                NavigationGroup::make('Правовые документы'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                StudioStats::class,
                UpcomingSessions::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
