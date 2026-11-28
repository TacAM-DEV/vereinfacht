<?php

namespace App\Filament\Resources\DashboardLinks\Pages;

use App\Filament\Resources\DashboardLinks\DashboardLinkResource;
use Filament\Actions\DeleteAction;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditDashboardLink extends EditRecord
{
    use Translatable;

    protected static string $resource = DashboardLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            LocaleSwitcher::make(),
        ];
    }
}
