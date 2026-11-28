<?php

namespace App\Console\Commands;

use App\Models\Club;
use App\Models\TaxAccountChart;
use App\Models\User;
use Database\Seeders\TaxAccountChartSeeder;
use Database\Seeders\TaxAccountSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * First setup of a new (production) instance, see docs/hosting.md.
 *
 * A fresh database has no users and no clubs. The super admin role is given per
 * club (see User::isSuperAdmin()), so the first super admin needs a first club
 * to be able to open the admin panel.
 */
class Install extends Command
{
    protected $signature = 'app:install
                            {--name= : Name of the super admin}
                            {--email= : Email of the super admin (login for the admin panel)}
                            {--club= : Title of the first club}
                            {--club-email= : Email of the first club}
                            {--address= : Street and number of the first club}
                            {--zip-code= : Zip code of the first club}
                            {--city= : City of the first club}
                            {--country=Germany : Country of the first club}';

    protected $description = 'Set up a new instance: reference data, first super admin, first club and the API token for the web frontend';

    public function handle(): int
    {
        if ($this->superAdminExists()) {
            $this->error('This instance is already installed (a super admin exists).');
            $this->line('To create a new API token for the web frontend run: php artisan app:web-token');

            return self::FAILURE;
        }

        $admin = [
            'name' => $this->option('name') ?? text('Name of the super admin', required: true),
            'email' => $this->option('email') ?? text('Email of the super admin (login for the admin panel)', required: true),
            'password' => password(
                'Password of the super admin (at least 12 characters)',
                required: true,
                validate: fn (string $value) => strlen($value) < 12 ? 'The password must have at least 12 characters.' : null,
            ),
        ];
        $confirmation = password('Repeat the password', required: true);

        if ($confirmation !== $admin['password']) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        $club = [
            'title' => $this->option('club') ?? text('Title of the first club', required: true),
            'email' => $this->option('club-email') ?? text('Email of the first club', required: true),
            'address' => $this->option('address') ?? text('Street and number of the first club', required: true),
            'zip_code' => $this->option('zip-code') ?? text('Zip code of the first club', required: true),
            'city' => $this->option('city') ?? text('City of the first club', required: true),
            'country' => $this->option('country'),
            'preferred_locale' => 'de',
        ];

        $validator = Validator::make(
            ['email' => $admin['email'], 'club_email' => $club['email'], 'password' => $admin['password']],
            [
                'email' => ['email', 'unique:users,email'],
                'club_email' => ['email'],
                'password' => ['min:12'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $token = DB::transaction(function () use ($admin, $club) {
            $this->seedReferenceData();

            $user = User::create([
                'name' => $admin['name'],
                'email' => $admin['email'],
                'password' => $admin['password'],
                'preferred_locale' => 'de',
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $firstClub = Club::create($club);

            setPermissionsTeamId($firstClub);
            $user->assignRole('super admin');
            setPermissionsTeamId(null);

            return $user->createToken(WebToken::TOKEN_NAME)->plainTextToken;
        });

        $this->info('Installed. Admin panel login: '.config('app.url').' with '.$admin['email']);
        $this->newLine();
        $this->line('API token for the web frontend (shown only once):');
        $this->line($token);
        $this->newLine();
        $this->line('Put it into API_BEARER_TOKEN in .env and restart the web frontend:');
        $this->line('docker compose up -d web_application');

        return self::SUCCESS;
    }

    private function superAdminExists(): bool
    {
        return User::whereHas('roles', fn ($query) => $query->where('name', 'super admin'))->exists();
    }

    /**
     * The chart of tax accounts (SKR 03) is needed for clubs and receipts. The
     * fake seeders add it in development, a production database has none.
     */
    private function seedReferenceData(): void
    {
        if (TaxAccountChart::exists()) {
            return;
        }

        $this->callSilently('db:seed', ['--class' => TaxAccountChartSeeder::class, '--force' => true]);
        $this->callSilently('db:seed', ['--class' => TaxAccountSeeder::class, '--force' => true]);
    }
}
