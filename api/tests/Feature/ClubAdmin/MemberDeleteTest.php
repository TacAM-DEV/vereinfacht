<?php

namespace Tests\Feature\ClubAdmin;

use App\Models\Club;
use App\Models\Division;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MemberDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private function adminOf(Club $club): User
    {
        $user = User::factory()->create();
        setPermissionsTeamId($club);
        $user->assignRole('club admin');

        return $user;
    }

    private function createMembership(Club $club): Membership
    {
        return Membership::factory()->create([
            'club_id' => $club->getKey(),
            'membership_type_id' => MembershipType::factory()->create([
                'club_id' => $club->getKey(),
            ])->getKey(),
        ]);
    }

    private function createMember(Club $club, Membership $membership): Member
    {
        return Member::factory()->create([
            'club_id' => $club->getKey(),
            'membership_id' => $membership->getKey(),
        ]);
    }

    public function test_admin_user_can_delete_a_member_that_owns_no_membership(): void
    {
        $club = Club::factory()->create();
        $membership = $this->createMembership($club);
        $owner = $this->createMember($club, $membership);
        $membership->update(['owner_member_id' => $owner->getKey()]);
        $member = $this->createMember($club, $membership);
        $member->divisions()->attach(Division::factory()->create(['club_id' => $club->getKey()]));

        $this
            ->actingAs($this->adminOf($club))
            ->jsonApi()
            ->delete("/api/v1/members/{$member->getKey()}")
            ->assertNoContent();

        $this->assertModelMissing($member);
        $this->assertDatabaseMissing('division_member', ['member_id' => $member->getKey()]);
        $this->assertModelExists($owner);
    }

    public function test_admin_user_cannot_delete_the_owner_of_a_membership(): void
    {
        $club = Club::factory()->create();
        $membership = $this->createMembership($club);
        $owner = $this->createMember($club, $membership);
        $membership->update(['owner_member_id' => $owner->getKey()]);

        $response = $this
            ->actingAs($this->adminOf($club))
            ->jsonApi()
            ->delete("/api/v1/members/{$owner->getKey()}");

        $response->assertStatus(422);
        $this->assertSame(
            __('member.delete_owner_error'),
            $response->json('errors.0.detail'),
        );
        $this->assertModelExists($owner);
    }

    public function test_super_admin_cannot_delete_the_owner_of_a_membership_either(): void
    {
        $club = Club::factory()->create();
        $membership = $this->createMembership($club);
        $owner = $this->createMember($club, $membership);
        $membership->update(['owner_member_id' => $owner->getKey()]);

        $superAdmin = User::factory()->create();
        $superAdmin->forceFill(['is_super_admin' => true])->save();

        $this
            ->actingAs($superAdmin)
            ->jsonApi()
            ->delete("/api/v1/members/{$owner->getKey()}")
            ->assertStatus(422);

        $this->assertModelExists($owner);
    }

    public function test_admin_user_cannot_delete_a_member_of_another_club(): void
    {
        $club = Club::factory()->create();
        $otherClub = Club::factory()->create();
        $member = $this->createMember($otherClub, $this->createMembership($otherClub));

        $this
            ->actingAs($this->adminOf($club))
            ->jsonApi()
            ->delete("/api/v1/members/{$member->getKey()}")
            ->assertNotFound(); // members of other clubs are not visible at all

        $this->assertModelExists($member);
    }
}
