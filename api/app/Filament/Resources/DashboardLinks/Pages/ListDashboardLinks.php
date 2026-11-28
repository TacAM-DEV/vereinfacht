<?php

namespace App\Filament\Resources\DashboardLinks\Pages;

use App\Filament\Resources\DashboardLinks\DashboardLinkResource;
use Filament\Actions\CreateAction;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListDashboardLinks extends ListRecords
{
    use Translatable;

    protected static string $resource = DashboardLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            LocaleSwitcher::make(),
        ];
    }
}
