<?php

namespace Tests\Feature\ClubAdmin;

use App\Models\Club;
use App\Models\Division;
use App\Models\DivisionMembershipType;
use App\Models\MembershipType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DivisionMembershipTypeTest extends TestCase
{
    use DatabaseTransactions;

    private function adminOf(Club $club): User
    {
        $user = User::factory()->create();
        setPermissionsTeamId($club);
        $user->assignRole('club admin');

        return $user;
    }

    private function createDivisionMembershipType(Club $club): DivisionMembershipType
    {
        return DivisionMembershipType::create([
            'division_id' => Division::factory()->create(['club_id' => $club->getKey()])->getKey(),
            'membership_type_id' => MembershipType::factory()->create(['club_id' => $club->getKey()])->getKey(),
            'monthly_fee' => 10,
        ]);
    }

    public function test_admin_user_can_add_a_membership_type_to_a_division(): void
    {
        $club = Club::factory()->create();
        $division = Division::factory()->create(['club_id' => $club->getKey()]);
        $membershipType = MembershipType::factory()->create(['club_id' => $club->getKey()]);

        $response = $this
            ->actingAs($this->adminOf($club))
            ->jsonApi()
            ->expects('division-membership-types')
            ->withData([
                'type' => 'division-membership-types',
                'attributes' => ['monthlyFee' => 12.5],
                'relationships' => [
                    'division' => ['data' => ['type' => 'divisions', 'id' => (string) $division->getKey()]],
                    'membershipType' => ['data' => ['type' => 'membership-types', 'id' => (string) $membershipType->getKey()]],
                ],
            ])
            ->post('/api/v1/division-membership-types');

        $response->assertCreated();

        $this->assertDatabaseHas('division_membership_type', [
            'division_id' => $division->getKey(),
            'membership_type_id' => $membershipType->getKey(),
            'monthly_fee' => 1250,
        ]);
    }

    public function test_admin_user_can_change_and_remove_own_division_membership_types(): void
    {
        $club = Club::factory()->create();
        $admin = $this->adminOf($club);
        $divisionMembershipType = $this->createDivisionMembershipType($club);

        $this
            ->actingAs($admin)
            ->jsonApi()
            ->expects('division-membership-types')
            ->withData([
                'type' => 'division-membership-types',
                'id' => (string) $divisionMembershipType->getKey(),
                'attributes' => ['monthlyFee' => 20],
            ])
            ->patch("/api/v1/division-membership-types/{$divisionMembershipType->getKey()}")
            ->assertOk();

        $this->assertSame(20.0, $divisionMembershipType->fresh()->monthly_fee);

        $this
            ->actingAs($admin)
            ->jsonApi()
            ->delete("/api/v1/division-membership-types/{$divisionMembershipType->getKey()}")
            ->assertNoContent();

        $this->assertNull($divisionMembershipType->fresh());
    }

    public function test_admin_user_cannot_change_or_remove_division_membership_types_of_other_clubs(): void
    {
        $admin = $this->adminOf(Club::factory()->create());
        $otherDivisionMembershipType = $this->createDivisionMembershipType(Club::factory()->create());

        $response = $this
            ->actingAs($admin)
            ->jsonApi()
            ->expects('division-membership-types')
            ->withData([
                'type' => 'division-membership-types',
                'id' => (string) $otherDivisionMembershipType->getKey(),
                'attributes' => ['monthlyFee' => 99],
            ])
            ->patch("/api/v1/division-membership-types/{$otherDivisionMembershipType->getKey()}");

        // The club scope hides resources of other clubs completely (see TenantIsolationTest).
        $response->assertNotFound();

        $response = $this
            ->actingAs($admin)
            ->jsonApi()
            ->delete("/api/v1/division-membership-types/{$otherDivisionMembershipType->getKey()}");

        $response->assertNotFound();
        $this->assertSame(10.0, $otherDivisionMembershipType->fresh()?->monthly_fee);
    }
}
