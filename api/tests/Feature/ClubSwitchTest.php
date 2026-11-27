<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Member;
use App\Models\User;
use Tests\TestCase;

class ClubSwitchTest extends TestCase
{
    private function clubAdminOf(Club ...$clubs): User
    {
        $user = User::factory()->create();

        foreach ($clubs as $club) {
            setPermissionsTeamId($club);
            $user->assignRole('club admin');
        }

        setPermissionsTeamId(null);

        return $user;
    }

    public function test_header_selects_a_managed_club(): void
    {
        [$first, $second] = Club::factory(2)->create();
        $user = $this->clubAdminOf($first, $second);
        $ownMember = Member::factory()->create(['club_id' => $second->id]);
        Member::factory()->create(['club_id' => $first->id]);

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('members')
            ->withHeader('X-Club-Id', (string) $second->id)
            ->get('/api/v1/members');

        $response->assertFetchedMany([$ownMember]);
        $this->assertEquals($second->id, getPermissionsTeamId());
    }

    public function test_header_with_a_club_the_user_does_not_manage_is_forbidden(): void
    {
        [$own, $foreign] = Club::factory(2)->create();
        $user = $this->clubAdminOf($own);

        $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('members')
            ->withHeader('X-Club-Id', (string) $foreign->id)
            ->get('/api/v1/members')
            ->assertForbidden();
    }

    public function test_header_with_a_club_where_the_user_is_no_club_admin_is_forbidden(): void
    {
        [$own, $other] = Club::factory(2)->create();
        $user = $this->clubAdminOf($own);
        setPermissionsTeamId($other);
        $user->assignRole('club treasurer');
        setPermissionsTeamId(null);

        $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('members')
            ->withHeader('X-Club-Id', (string) $other->id)
            ->get('/api/v1/members')
            ->assertForbidden();
    }

    public function test_invalid_header_is_forbidden(): void
    {
        $club = Club::factory()->create();
        $user = $this->clubAdminOf($club);

        $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('members')
            ->withHeader('X-Club-Id', "{$club->id} OR 1=1")
            ->get('/api/v1/members')
            ->assertForbidden();
    }

    public function test_without_header_the_default_club_is_used(): void
    {
        [$first, $second] = Club::factory(2)->create();
        $user = $this->clubAdminOf($first, $second);

        $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('members')
            ->get('/api/v1/members')
            ->assertOk();

        $this->assertEquals($user->getDefaultClub()->id, getPermissionsTeamId());
    }

    public function test_club_tokens_ignore_the_header(): void
    {
        [$club, $other] = Club::factory(2)->create();

        $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('clubs')
            ->withHeader('X-Club-Id', (string) $other->id)
            ->get("/api/v1/clubs/{$club->id}")
            ->assertOk();

        $this->assertEquals($club->id, getPermissionsTeamId());
    }

    public function test_managed_clubs_lists_only_clubs_with_the_club_admin_role(): void
    {
        [$first, $second, $memberOnly] = Club::factory(3)->create();
        Club::factory()->create();
        $user = $this->clubAdminOf($first, $second);
        setPermissionsTeamId($memberOnly);
        $user->assignRole('club treasurer');
        setPermissionsTeamId(null);

        $response = $this
            ->actingAs($user)
            ->withHeader('X-Club-Id', (string) $second->id)
            ->getJson('/api/v1/managed-clubs')
            ->assertOk();

        $this->assertEquals(
            [(string) $first->id, (string) $second->id],
            collect($response->json('data'))->pluck('id')->all(),
        );
        $this->assertEquals(
            [false, true],
            collect($response->json('data'))->pluck('current')->all(),
        );
    }
}
