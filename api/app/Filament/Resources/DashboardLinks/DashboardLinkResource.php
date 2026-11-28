<?php

namespace App\Filament\Resources\DashboardLinks;

use App\Filament\Resources\DashboardLinks\Pages\CreateDashboardLink;
use App\Filament\Resources\DashboardLinks\Pages\EditDashboardLink;
use App\Filament\Resources\DashboardLinks\Pages\ListDashboardLinks;
use App\Models\DashboardLink;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

/**
 * Support buttons on the dashboard of the club management (the same for all
 * clubs): how many, where they point to and in which order.
 */
class DashboardLinkResource extends Resource
{
    use Translatable;

    protected static ?string $model = DashboardLink::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected static bool $isScopedToTenant = false;

    public static function getModelLabel(): string
    {
        return trans_choice('dashboard-link.label', 1);
    }

    public static function getPluralModelLabel(): string
    {
        return trans_choice('dashboard-link.label', 2);
    }

    public static function getIconOptions(): array
    {
        return collect(DashboardLink::ICONS)
            ->mapWithKeys(fn (string $icon) => [$icon => __("dashboard-link.icons.{$icon}")])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('dashboard-link.title'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label(__('dashboard-link.description'))
                    ->helperText(__('dashboard-link.description_help'))
                    ->maxLength(500),
                TextInput::make('url')
                    ->label(__('dashboard-link.url'))
                    ->helperText(__('dashboard-link.url_help'))
                    ->required()
                    ->maxLength(2048)
                    ->regex(DashboardLink::URL_PATTERN),
                Select::make('icon')
                    ->label(__('dashboard-link.icon'))
                    ->options(self::getIconOptions())
                    ->default('link')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('title')
                    ->label(__('dashboard-link.title')),
                TextColumn::make('url')
                    ->label(__('dashboard-link.url'))
                    ->limit(60),
                TextColumn::make('icon')
                    ->label(__('dashboard-link.icon'))
                    ->formatStateUsing(fn (string $state) => self::getIconOptions()[$state] ?? $state),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDashboardLinks::route('/'),
            'create' => CreateDashboardLink::route('/create'),
            'edit' => EditDashboardLink::route('/{record}/edit'),
        ];
    }
}
