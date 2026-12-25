<?php

namespace App\Models;

use App\Enums\ServerUpdateStatusEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An update of this instance. The app only stores the request; the work is
 * done by scripts/update.sh on the host (see docs/hosting.md).
 */
class ServerUpdate extends Model
{
    /** A request nobody picked up must not start an update out of the blue later. */
    public const PENDING_MINUTES = 60;

    /** After this time a running update is considered dead (e.g. server restarted). */
    public const RUNNING_MINUTES = 120;

    public const STEPS = ['backup', 'build', 'restart', 'check'];

    protected $fillable = [
        'user_id',
        'status',
        'step',
        'from_commit',
        'to_commit',
        'message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ServerUpdateStatusEnum::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [ServerUpdateStatusEnum::PENDING, ServerUpdateStatusEnum::RUNNING]);
    }

    /** Close requests and updates that will never finish. */
    public static function closeStale(): void
    {
        self::query()
            ->where('status', ServerUpdateStatusEnum::PENDING)
            ->where('created_at', '<', now()->subMinutes(self::PENDING_MINUTES))
            ->update(['status' => ServerUpdateStatusEnum::EXPIRED, 'finished_at' => now()]);

        self::query()
            ->where('status', ServerUpdateStatusEnum::RUNNING)
            ->where('started_at', '<', now()->subMinutes(self::RUNNING_MINUTES))
            ->update(['status' => ServerUpdateStatusEnum::FAILED, 'finished_at' => now()]);
    }
}
