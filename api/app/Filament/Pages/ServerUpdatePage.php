<?php

namespace App\Filament\Pages;

use App\Enums\ServerUpdateStatusEnum;
use App\Models\ServerUpdate;
use App\Models\ServerUpdateCheck;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;

/**
 * Shows the installed version and lets super admins request an update. The
 * page cannot choose what gets installed: branch and commands are defined on
 * the host (scripts/update.sh).
 */
class ServerUpdatePage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static ?string $slug = 'server-update';

    protected static ?int $navigationSort = 100;

    protected string $view = 'filament.admin.pages.server-update';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function getNavigationLabel(): string
    {
        return __('server-update.title');
    }

    public function getTitle(): string
    {
        return __('server-update.title');
    }

    public function getCheck(): ?ServerUpdateCheck
    {
        return ServerUpdateCheck::query()->first();
    }

    public function getOpenUpdate(): ?ServerUpdate
    {
        return ServerUpdate::query()->open()->latest('id')->first();
    }

    /**
     * @return Collection<int, ServerUpdate>
     */
    public function getHistory(): Collection
    {
        return ServerUpdate::query()->with('user')->latest('id')->limit(10)->get();
    }

    public function canRequestUpdate(): bool
    {
        $check = $this->getCheck();

        return static::canAccess()
            && $check?->isActive()
            && $check->hasUpdate()
            && $this->getOpenUpdate() === null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('update')
                ->label(__('server-update.update_now'))
                ->icon('heroicon-o-arrow-down-tray')
                ->requiresConfirmation()
                ->modalHeading(__('server-update.confirm_heading'))
                ->modalDescription(__('server-update.confirm_description'))
                ->modalSubmitActionLabel(__('server-update.update_now'))
                ->visible(fn (): bool => $this->canRequestUpdate())
                ->action(function (): void {
                    // the state may have changed since the page was loaded
                    if (! $this->canRequestUpdate()) {
                        return;
                    }

                    ServerUpdate::create([
                        'user_id' => auth()->id(),
                        'status' => ServerUpdateStatusEnum::PENDING,
                        'from_commit' => config('app.commit'),
                    ]);

                    Notification::make()
                        ->title(__('server-update.requested'))
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        ServerUpdate::closeStale();

        return [
            'check' => $this->getCheck(),
            'openUpdate' => $this->getOpenUpdate(),
            'history' => $this->getHistory(),
        ];
    }
}
