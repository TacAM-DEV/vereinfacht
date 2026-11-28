<?php

namespace App\JsonApi\V1\DashboardLinks;

use App\Models\DashboardLink;
use LaravelJsonApi\Eloquent\Fields\ID;
use LaravelJsonApi\Eloquent\Fields\Number;
use LaravelJsonApi\Eloquent\Fields\Str;
use LaravelJsonApi\Eloquent\Schema;

class DashboardLinkSchema extends Schema
{
    public static string $model = DashboardLink::class;

    /**
     * The links in the order of the admin console.
     */
    protected $defaultSort = ['sort', 'id'];

    /**
     * Title and description in the language of the request (Accept-Language).
     */
    public function fields(): array
    {
        return [
            ID::make(),
            Str::make('title')->readOnly(),
            Str::make('description')->readOnly(),
            Str::make('url')->readOnly(),
            Str::make('icon')->readOnly(),
            Number::make('sort')->sortable()->readOnly(),
        ];
    }

    public function filters(): array
    {
        return [];
    }

    public function pagination(): ?\LaravelJsonApi\Eloquent\Contracts\Paginator
    {
        return null;
    }
}
