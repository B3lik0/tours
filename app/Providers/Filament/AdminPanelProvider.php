<?php

namespace App\Providers\Filament;

use App\Filament\Middleware\SetAdminLocale;
use App\Models\Tour;
use App\Services\Admin\TourPreview;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Tours')
            ->authGuard('web')
            // The team signs in at /admin/login, separate from the customers' login.
            // Same users table and session guard; canAccessPanel() still decides who may enter.
            ->login()
            ->colors([
                'primary' => Color::Teal,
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
            ->userMenuItems([
                Action::make('adminLocale')
                    ->label(fn () => __('admin.panel.language'))
                    ->icon('heroicon-o-language')
                    ->url(fn (): string => request()->fullUrlWithQuery([
                        'admin_locale' => app()->getLocale() === 'es' ? 'en' : 'es',
                    ])),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                SetAdminLocale::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        Route::middleware(['web', 'auth'])
            ->get('admin/tours/{tour}/preview', function (Request $request, Tour $tour) {
                abort_unless($request->user()?->can('view', $tour), 403);

                $locale = $request->query('locale');

                return app(TourPreview::class)->render(
                    $tour,
                    in_array($locale, ['es', 'en'], true) ? $locale : 'es',
                );
            })
            ->name('admin.tours.preview');
    }
}
