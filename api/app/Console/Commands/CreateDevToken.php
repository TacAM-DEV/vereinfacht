<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateDevToken extends Command
{
    protected $signature = 'dev:token
                            {--email=hello@vereinfacht.digital : Email of the user the token is created for}
                            {--name=Super Admin Token : Name of the token}';

    protected $description = 'Create an API token for local development and print it (plain text only)';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('This command must not be used in production.');

            return self::FAILURE;
        }

        $user = User::where('email', $this->option('email'))->first();

        if (! $user) {
            $this->error("No user found with email {$this->option('email')}. Did you seed the database?");

            return self::FAILURE;
        }

        // Replace an existing token with the same name so it does not pile up on repeated setups.
        $user->tokens()->where('name', $this->option('name'))->delete();

        $this->line($user->createToken($this->option('name'))->plainTextToken);

        return self::SUCCESS;
    }
}
