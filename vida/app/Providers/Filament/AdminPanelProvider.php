<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\ExigirCambioContrasena;
use App\Http\Middleware\FilamentAuthenticate;
use App\Support\Superficie\DestinoInicial;
use Filament\Actions\Action;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Proveedor del panel de administración de Filament.
 */
class AdminPanelProvider extends PanelProvider
{
    /**
     * Construye el panel de administración.
     *
     * @param Panel $panel Panel base.
     *
     * @return Panel
     */
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->colors([
                'primary' => Color::Blue,
            ])
            // Sin selector claro/oscuro: el tema VIDA solo define variantes en modo claro
            // (docs/design-system/SKILL.md — "Don't produce dark-mode variants unless asked").
            ->darkMode(false)
            // Vuelta a la superficie operativa, simétrica a «Administración» en el menú de
            // usuario de la operativa (R4.3). Solo a quien tiene superficie operativa.
            ->userMenuItems([
                Action::make('volver-operativa')
                    ->label('Volver a VIDA')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->url(fn (): string => DestinoInicial::para(auth()->user()))
                    ->visible(fn (): bool => auth()->user() !== null
                        && DestinoInicial::superficie(auth()->user()) !== null),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): HtmlString {
                    // Cargar el theme de Filament compilado por Vite: incluye utilidades
                    // Tailwind para las vistas Livewire en modales/SlideOvers + tokens CSS.
                    // Fallback al fichero estático si no hay build de Vite disponible.
                    try {
                        $href = Vite::asset('resources/css/filament/admin/theme.css');

                        return new HtmlString('<link rel="stylesheet" href="'.$href.'">');
                    } catch (\Exception) {
                        return new HtmlString('<link rel="stylesheet" href="'.asset('css/filament-vida.css').'">');
                    }
                }
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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
                FilamentAuthenticate::class,
                ExigirCambioContrasena::class,
            ]);
    }
}
