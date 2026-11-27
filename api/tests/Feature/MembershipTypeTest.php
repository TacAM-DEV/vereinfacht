<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MembershipType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MembershipTypeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_club_can_only_get_own_membership_types(): void
    {
        $club = Club::factory()->create();
        $otherClub = Club::factory()->create();

        $membershipTypes = MembershipType::factory(3)->create([
            'club_id' => $club->getKey(),
        ]);
        $otherMembershipType = MembershipType::factory()->create([
            'club_id' => $otherClub->getKey(),
        ]);

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('membership-types')
            ->get("/api/v1/clubs/{$club->getKey()}/membership-types");

        $response
            ->assertOk()
            ->assertFetchedMany($membershipTypes)
            ->assertJsonMissing([
                'data' => [
                    [
                        'type' => 'membership-types',
                        'id' => $otherMembershipType->getKey(),
                    ],
                ],
            ]);

        $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('membershipTypes')
            ->get("/api/v1/clubs/{$otherClub->getKey()}/membership-types")
            ->assertStatus(404);
    }

    private function storeMembershipType(Club $club, array $title, array $description)
    {
        return $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('membership-types')
            ->withData([
                'type' => 'membership-types',
                'attributes' => [
                    'titleTranslations' => $title,
                    'descriptionTranslations' => $description,
                    'monthlyFee' => 10,
                    'minimumNumberOfMonths' => 1,
                    'minimumNumberOfMembers' => 1,
                    'maximumNumberOfMembers' => 1,
                ],
                'relationships' => [
                    'club' => ['data' => ['type' => 'clubs', 'id' => (string) $club->getKey()]],
                ],
            ])
            ->post('/api/v1/membership-types');
    }

    public function test_membership_type_needs_at_least_one_language_for_title_and_description(): void
    {
        $club = Club::factory()->create();
        $empty = ['de' => '', 'en' => ''];

        $this->storeMembershipType($club, $empty, ['de' => 'Beschreibung', 'en' => ''])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/titleTranslations');

        $this->storeMembershipType($club, ['de' => 'Titel', 'en' => ''], $empty)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/descriptionTranslations');

        $this->storeMembershipType($club, ['de' => 'Titel', 'en' => ''], ['de' => '', 'en' => 'Description'])
            ->assertCreated();
    }

    public function test_membership_type_update_cannot_clear_all_languages(): void
    {
        $club = Club::factory()->create();
        $membershipType = MembershipType::factory()->create(['club_id' => $club->getKey()]);

        $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('membership-types')
            ->withData([
                'type' => 'membership-types',
                'id' => (string) $membershipType->getKey(),
                'attributes' => [
                    'titleTranslations' => ['de' => '', 'en' => ''],
                    'descriptionTranslations' => ['de' => 'Beschreibung'],
                    'monthlyFee' => 10,
                    'minimumNumberOfMonths' => 1,
                    'minimumNumberOfMembers' => 1,
                    'maximumNumberOfMembers' => 1,
                ],
            ])
            ->patch("/api/v1/membership-types/{$membershipType->getKey()}")
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/titleTranslations');
    }
}
