<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Registration;
use App\Http\Middleware\EnsureSubscription;
use App\Http\Middleware\FilamentAuthenticate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->registration(Registration::class)
            ->brandName('My Bee')
            ->brandLogo(asset('images/brand/mybee-lockup.png'))
            ->darkModeBrandLogo(asset('images/brand/mybee-lockup.png'))
            ->brandLogoHeight('3.25rem')
            ->favicon(asset('images/brand/mybee-mark.png'))
            ->font('Cairo', provider: GoogleFontProvider::class)
            ->colors([
                'primary' => Color::hex('#ebb81e'),
                'warning' => Color::hex('#b88912'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                \App\Http\Middleware\ConfigureSubscribeEmbedSession::class,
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
                FilamentAuthenticate::class,
                EnsureSubscription::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label(fn (): string => __('main.users_management'))
                    ->icon('heroicon-o-users')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label(fn (): string => __('main.reports_management'))
                    ->icon('heroicon-o-flag')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label(fn (): string => __('main.companies_management'))
                    ->icon('heroicon-o-flag')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label(fn (): string => __('main.subscriptions_management'))
                    ->icon('heroicon-o-inbox-stack')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label(fn (): string => __('main.coupons_management'))
                    ->icon('heroicon-o-receipt-percent')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label(fn (): string => __('main.settings'))
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->gridColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 2,
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
            ])
            ->sidebarFullyCollapsibleOnDesktop()
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn (): string => view('partials.livewire-session-guard')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): string => Blade::render('<div class="mybee-auth-honeycomb" aria-hidden="true"></div><div class="mybee-auth-glow" aria-hidden="true"></div>'),
                scopes: [
                    Registration::class,
                ],
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => <<<'HTML'
                    <script>
                        document.documentElement.classList.remove('dark');
                        document.documentElement.style.colorScheme = 'light';
                    </script>
                HTML,
                scopes: [
                    Registration::class,
                ],
            )
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn (): string => <<<'HTML'
                    <script>
                        (function () {
                            if (window.__mybeeRegisterLight) {
                                return;
                            }

                            window.__mybeeRegisterLight = true;

                            var root = document.documentElement;

                            var sync = function () {
                                var lock = document.querySelector('[data-mybee-light-only]');

                                if (lock) {
                                    root.classList.remove('dark');
                                    root.style.colorScheme = 'light';

                                    if (window.Alpine && typeof window.Alpine.store === 'function') {
                                        try {
                                            if (window.Alpine.store('theme') !== 'light') {
                                                window.Alpine.store('theme', 'light');
                                            }
                                        } catch (e) {}
                                    }

                                    return;
                                }

                                var saved = localStorage.getItem('theme') || 'system';
                                var dark = saved === 'dark' || (saved === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

                                root.classList.toggle('dark', dark);
                                root.style.colorScheme = dark ? 'dark' : '';

                                if (window.Alpine && typeof window.Alpine.store === 'function') {
                                    try {
                                        var next = dark ? 'dark' : 'light';

                                        if (window.Alpine.store('theme') !== next) {
                                            window.Alpine.store('theme', next);
                                        }
                                    } catch (e) {}
                                }
                            };

                            sync();
                            document.addEventListener('alpine:initialized', sync);
                            document.addEventListener('livewire:navigated', sync);
                            new MutationObserver(sync).observe(root, { attributes: true, attributeFilter: ['class'] });
                        })();
                    </script>
                HTML,
                scopes: [
                    Registration::class,
                ],
            );
    }
}
