<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * A support button on the dashboard of the club management, the same for all
 * clubs. Managed by super admins in the admin console.
 */
class DashboardLink extends Model
{
    use HasTranslations;

    /** Icons the club management can show; "signal" is shown as a highlighted chat card. */
    public const ICONS = ['link', 'phone', 'email', 'signal'];

    /** Allowed targets: web pages, e-mail addresses and phone numbers. */
    public const URL_PATTERN = '/^(https?:\/\/|mailto:|tel:)\S+$/i';

    public array $translatable = [
        'title',
        'description',
    ];

    protected $fillable = [
        'title',
        'description',
        'url',
        'icon',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }
}
