<?php

namespace App\Enums;

enum ServerUpdateStatusEnum: string
{
    case PENDING = 'pending';
    case RUNNING = 'running';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
    case EXPIRED = 'expired';

    public function color(): string
    {
        return match ($this) {
            self::PENDING, self::RUNNING => 'info',
            self::SUCCEEDED => 'success',
            self::FAILED => 'danger',
            self::EXPIRED => 'gray',
        };
    }
}
