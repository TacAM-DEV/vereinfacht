<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * What scripts/update.sh on the host found out about newer versions (one row).
 */
class ServerUpdateCheck extends Model
{
    /** The script reports every few minutes; without a report it is not running. */
    public const ACTIVE_MINUTES = 15;

    protected $fillable = [
        'branch',
        'latest_commit',
        'changes',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'checked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->checked_at->isAfter(now()->subMinutes(self::ACTIVE_MINUTES));
    }

    public function hasUpdate(): bool
    {
        return $this->latest_commit !== config('app.commit');
    }
}
