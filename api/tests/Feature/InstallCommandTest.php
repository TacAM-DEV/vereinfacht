<?php

namespace Tests\Feature;

use App\Console\Commands\WebToken;
use App\Models\Club;
use App\Models\TaxAccountChart;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class InstallCommandTest extends TestCase
{
    private const PASSWORD = 'a-long-secret-password';

    private function install(array $options = [], string $confirmation = self::PASSWORD)
    {
        return $this->artisan('app:install', array_merge([
            '--name' => 'Jane Admin',
            '--email' => 'jane@example.org',
            '--club' => 'TSV Example',
            '--club-email' => 'info@tsv-example.org',
            '--address' => 'Main Street 1',
            '--zip-code' => '24392',
            '--city' => 'Example Town',
        ], $options))
            ->expectsQuestion('Password of the super admin (at least 12 characters)', self::PASSWORD)
            ->expectsQuestion('Repeat the password', $confirmation);
    }

    public function test_install_creates_super_admin_club_and_web_token(): void
    {
        $this->install()->assertSuccessful();

        $user = User::where('email', 'jane@example.org')->firstOrFail();
        $club = Club::where('title', 'TSV Example')->firstOrFail();

        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('tsv-example', $club->slug);

        // reference data the fake seeders add in development
        $this->assertSame('SKR 03', TaxAccountChart::first()->title);
        $this->assertSame(TaxAccountChart::first()->id, $club->tax_account_chart_id);

        // super admin in the first club, so the admin panel opens
        setPermissionsTeamId($club);
        $this->assertTrue($user->fresh()->isSuperAdmin());
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue($user->canAccessTenant($club));

        $this->assertSame(1, $user->tokens()->where('name', WebToken::TOKEN_NAME)->count());
    }

    public function test_web_token_replaces_the_token_and_authenticates_against_the_api(): void
    {
        $this->install()->assertSuccessful();
        $oldTokenId = PersonalAccessToken::sole()->id;

        $this->assertSame(0, Artisan::call('app:web-token'));
        $plainTextToken = trim(Artisan::output());

        $newToken = PersonalAccessToken::where('name', WebToken::TOKEN_NAME)->sole();
        $this->assertNotSame($oldTokenId, $newToken->id, 'the previous token is revoked');

        $this->withToken($plainTextToken)
            ->jsonApi()
            ->get('/api/v1/clubs')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.title', 'TSV Example');
    }

    public function test_install_refuses_to_run_twice(): void
    {
        $this->install()->assertSuccessful();

        $this->artisan('app:install')->assertFailed();

        $this->assertSame(1, User::count());
        $this->assertSame(1, Club::count());
    }

    public function test_install_fails_when_passwords_do_not_match(): void
    {
        $this->install(confirmation: 'another-long-password')->assertFailed();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Club::count());
    }

    public function test_install_fails_with_invalid_email(): void
    {
        $this->install(['--email' => 'not-an-email'])->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_web_token_fails_without_super_admin(): void
    {
        User::factory()->create();

        $this->artisan('app:web-token')->assertFailed();
    }
}
