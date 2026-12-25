<?php

namespace App\Providers;

use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;

final class MasterPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('master')->path('panel/master')
            ->brandName('TINUTUAN')->brandLogo(asset('brand/logo.png'))->brandLogoHeight('3rem')->favicon(asset('brand/tinutuan-ikon.svg'))
            ->font('Plus Jakarta Sans', url: asset('brand/font.css'), provider: LocalFontProvider::class)
            ->darkMode(false)->colors(['primary' => Color::hex('#1F6B4A')])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->navigationItems([
                NavigationItem::make('Kembali ke dasbor')->url('/panel')->sort(99),
                NavigationItem::make('Impor dan pengaturan')->url('/panel/pengaturan')->sort(98),
            ])
            ->middleware(['web', DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware(['auth', Authenticate::class]);
    }
}
