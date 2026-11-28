<?php

namespace App\Filament\Resources\DashboardLinks\Pages;

use App\Filament\Resources\DashboardLinks\DashboardLinkResource;

use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateDashboardLink extends CreateRecord
{
    use Translatable;

    protected static string $resource = DashboardLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
