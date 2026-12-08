<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\TaxAccountChart;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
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

    public function test_install_creates_super_admin_and_club(): void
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

        // global super admin, so the admin panel opens
        $user = $user->fresh();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue($user->canAccessTenant($club));

        // club admin of the first club, so the club management login works too
        $this->assertSame($club->id, $user->getDefaultClub()?->id);
        $this->assertTrue($user->managedClubs()->contains('id', $club->id));

        // the web frontend needs no API token any more
        $this->assertSame(0, $user->tokens()->count());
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
}
