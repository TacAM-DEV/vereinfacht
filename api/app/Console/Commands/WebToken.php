<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Creates the API token the web frontend uses for its server side requests
 * (API_BEARER_TOKEN). Unlike dev:token it may run in production, see docs/hosting.md.
 */
class WebToken extends Command
{
    public const TOKEN_NAME = 'Web application';

    protected $signature = 'app:web-token
                            {--email= : Email of the super admin the token belongs to (default: the first super admin)}';

    protected $description = 'Create a new API token for the web frontend and revoke the previous one';

    public function handle(): int
    {
        $query = User::whereHas('roles', fn ($query) => $query->where('name', 'super admin'));

        if ($this->option('email')) {
            $query->where('email', $this->option('email'));
        }

        $user = $query->orderBy('id')->first();

        if (! $user) {
            $this->error($this->option('email')
                ? "No super admin found with email {$this->option('email')}."
                : 'No super admin found. Run php artisan app:install first.');

            return self::FAILURE;
        }

        $user->tokens()->where('name', self::TOKEN_NAME)->delete();

        $this->line($user->createToken(self::TOKEN_NAME)->plainTextToken);

        return self::SUCCESS;
    }
}
