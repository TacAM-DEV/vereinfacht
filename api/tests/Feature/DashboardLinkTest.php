<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\DashboardLink;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardLinkTest extends TestCase
{
    use DatabaseTransactions;

    private function createLinks(): void
    {
        DashboardLink::create([
            'title' => ['de' => 'Zweiter', 'en' => 'Second'],
            'url' => 'https://example.org',
            'icon' => 'link',
            'sort' => 2,
        ]);
        DashboardLink::create([
            'title' => ['de' => 'Erster', 'en' => 'First'],
            'description' => ['de' => '0461 123', 'en' => '0461 123'],
            'url' => 'tel:0461123',
            'icon' => 'phone',
            'sort' => 1,
        ]);
    }

    public function test_club_admin_gets_the_links_sorted_in_the_request_language(): void
    {
        $this->createLinks();
        $user = User::factory()->create();
        $club = Club::factory()->create();
        setPermissionsTeamId($club);
        $user->assignRole('club admin');

        foreach (['de' => ['Erster', 'Zweiter'], 'en' => ['First', 'Second']] as $locale => $titles) {
            $response = $this
                ->actingAs($user)
                ->jsonApi()
                ->expects('dashboard-links')
                ->withHeader('Accept-Language', $locale)
                ->get('/api/v1/dashboard-links')
                ->assertOk();

            $this->assertSame($titles, collect($response->json('data'))->pluck('attributes.title')->all());
        }

        $this->assertSame('tel:0461123', $response->json('data.0.attributes.url'));
        $this->assertSame('phone', $response->json('data.0.attributes.icon'));
    }

    public function test_every_club_gets_the_same_links(): void
    {
        $this->createLinks();

        foreach (Club::factory(2)->create() as $club) {
            $this
                ->actingAs($club)
                ->jsonApi()
                ->expects('dashboard-links')
                ->get('/api/v1/dashboard-links')
                ->assertOk()
                ->assertJsonCount(2, 'data');
        }
    }

    public function test_links_cannot_be_changed_via_the_api_or_read_without_login(): void
    {
        $this->jsonApi()->expects('dashboard-links')->get('/api/v1/dashboard-links')->assertUnauthorized();

        $this
            ->actingAs(Club::factory()->create())
            ->jsonApi()
            ->withData(['type' => 'dashboard-links', 'attributes' => ['url' => 'https://evil.example']])
            ->post('/api/v1/dashboard-links')
            ->assertStatus(405);

        $this->assertDatabaseMissing('dashboard_links', ['url' => 'https://evil.example']);
    }

    public function test_only_super_admins_can_open_the_links_in_the_admin_console(): void
    {
        $club = Club::factory()->create();
        $superAdmin = User::factory()->create();
        $clubAdmin = User::factory()->create();
        setPermissionsTeamId($club);
        $superAdmin->assignRole('super admin');
        $clubAdmin->assignRole('club admin');

        $this->actingAs($superAdmin)->get("/admin/{$club->id}/dashboard-links")->assertOk();
        $this->actingAs($superAdmin)->get("/admin/{$club->id}/dashboard-links/create")->assertOk();
        $this->actingAs($clubAdmin)->get("/admin/{$club->id}/dashboard-links")->assertForbidden();
    }

    public function test_import_command_creates_the_former_support_links_once(): void
    {
        $this->artisan('dashboard-links:import', [
            '--signal' => 'https://signal.group/#abc',
            '--phone' => '0461 150653625',
            '--email' => 'hello@example.org',
        ])->assertSuccessful();

        $links = DashboardLink::orderBy('sort')->get();
        $this->assertSame(['signal', 'phone', 'email'], $links->pluck('icon')->all());
        $this->assertSame(['https://signal.group/#abc', 'tel:0461150653625', 'mailto:hello@example.org'], $links->pluck('url')->all());
        $this->assertSame('Telefonischer Support', $links[1]->getTranslation('title', 'de'));
        $this->assertSame('0461 150653625', $links[1]->getTranslation('description', 'en'));

        // running it again does not create duplicates
        $this->artisan('dashboard-links:import', ['--email' => 'hello@example.org'])->assertSuccessful();
        $this->assertSame(3, DashboardLink::count());

        $this->artisan('dashboard-links:import')->assertFailed();
        $this->artisan('dashboard-links:import', ['--email' => 'no-mail'])->assertFailed();
    }
}
