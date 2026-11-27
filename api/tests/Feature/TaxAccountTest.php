<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Club;
use App\Models\TaxAccount;
use App\Models\TaxAccountChart;

class TaxAccountTest extends TestCase
{
    public function test_club_can_only_get_related_tax_accounts(): void
    {
        $taxAccountChart = TaxAccountChart::factory()->create();
        $otherTaxAccountChart = TaxAccountChart::factory()->create();
        $club = Club::factory()->create([
            'tax_account_chart_id' => $taxAccountChart->getKey(),
        ]);

        $taxAccounts = TaxAccount::factory(3)->create([
            'tax_account_chart_id' => $taxAccountChart->getKey(),
            'club_id' => $club->getKey(),
        ]);

        $otherClub = Club::factory()->create();
        $otherTaxAccount = TaxAccount::factory()->create([
            'tax_account_chart_id' => $otherTaxAccountChart->getKey(),
            'club_id' => $otherClub->getKey(),
        ]);

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('tax-accounts')
            ->get('/api/v1/tax-accounts');

        $response->assertOk()->assertFetchedMany($taxAccounts);

        $this->assertNotContains((string) $otherTaxAccount->id, $response->json('data.*.id'));
    }

    public function test_club_can_get_custom_tax_accounts_with_null_chart_relation(): void
    {
        $taxAccountChart = TaxAccountChart::factory()->create();
        $club = Club::factory()->create([
            'tax_account_chart_id' => $taxAccountChart->getKey(),
        ]);

        $chartTaxAccounts = TaxAccount::factory(2)->create([
            'tax_account_chart_id' => $taxAccountChart->getKey(),
            'club_id' => $club->getKey(),
        ]);

        $customTaxAccounts = TaxAccount::factory(2)->create([
            'tax_account_chart_id' => null,
            'club_id' => $club->getKey(),
        ]);

        $otherClub = Club::factory()->create();
        $otherTaxAccount = TaxAccount::factory()->create([
            'tax_account_chart_id' => null,
            'club_id' => $otherClub->getKey(),
        ]);

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('tax-accounts')
            ->get('/api/v1/tax-accounts');

        $response->assertOk();

        $expectedTaxAccounts = $chartTaxAccounts->merge($customTaxAccounts);
        $response->assertFetchedMany($expectedTaxAccounts);

        $this->assertNotContains((string) $otherTaxAccount->id, $response->json('data.*.id'));
    }

    public function test_club_without_chart_can_only_get_custom_tax_accounts(): void
    {
        $club = Club::factory()->create([
            'tax_account_chart_id' => null,
        ]);

        $customTaxAccounts = TaxAccount::factory(2)->create([
            'tax_account_chart_id' => null,
            'club_id' => $club->getKey(),
        ]);

        $taxAccountChart = TaxAccountChart::factory()->create();
        $chartTaxAccounts = TaxAccount::factory(2)->create([
            'tax_account_chart_id' => $taxAccountChart->getKey(),
            'club_id' => $club->getKey(),
        ]);

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('tax-accounts')
            ->get('/api/v1/tax-accounts');

        $response->assertOk();

        $response->assertFetchedMany($customTaxAccounts);

        foreach ($chartTaxAccounts as $taxAccount) {
            $this->assertNotContains((string) $taxAccount->id, $response->json('data.*.id'));
        }
    }

    public function test_club_cannot_create_tax_account_with_existing_account_number(): void
    {
        $club = Club::factory()->create(['tax_account_chart_id' => null]);
        TaxAccount::factory()->create([
            'club_id' => $club->getKey(),
            'tax_account_chart_id' => null,
            'account_number' => '4100',
        ]);

        $response = $this->createTaxAccount($club, '4100');

        $response->assertErrorStatus([
            'status' => '422',
            'source' => ['pointer' => '/data/attributes/accountNumber'],
        ]);
        $this->assertDatabaseCount('tax_accounts', 1);
    }

    public function test_club_cannot_create_tax_account_with_account_number_of_its_chart(): void
    {
        $chart = TaxAccountChart::factory()->create();
        $club = Club::factory()->create(['tax_account_chart_id' => $chart->getKey()]);
        TaxAccount::factory()->create([
            'club_id' => null,
            'tax_account_chart_id' => $chart->getKey(),
            'account_number' => '4100',
        ]);

        $response = $this->createTaxAccount($club, '4100');

        $response->assertErrorStatus([
            'status' => '422',
            'source' => ['pointer' => '/data/attributes/accountNumber'],
        ]);
    }

    public function test_club_can_create_tax_account_with_account_number_used_elsewhere(): void
    {
        // Club::creating() assigns the first chart to every new club, so the
        // chart of the club has to be created before the other chart.
        $clubChart = TaxAccountChart::factory()->create();
        $otherChart = TaxAccountChart::factory()->create();
        $club = Club::factory()->create();
        $otherClub = Club::factory()->create();
        $this->assertSame($clubChart->getKey(), $club->tax_account_chart_id);

        // same number in another club and in a chart the club does not use
        TaxAccount::factory()->create([
            'club_id' => $otherClub->getKey(),
            'tax_account_chart_id' => null,
            'account_number' => '4100',
        ]);
        TaxAccount::factory()->create([
            'club_id' => null,
            'tax_account_chart_id' => $otherChart->getKey(),
            'account_number' => '4100',
        ]);

        $response = $this->createTaxAccount($club, '4100');

        $response->assertCreated();
        $this->assertDatabaseHas('tax_accounts', [
            'club_id' => $club->getKey(),
            'account_number' => '4100',
        ]);
    }

    public function test_club_can_update_tax_account_keeping_its_account_number(): void
    {
        $club = Club::factory()->create(['tax_account_chart_id' => null]);
        $taxAccount = TaxAccount::factory()->create([
            'club_id' => $club->getKey(),
            'tax_account_chart_id' => null,
            'account_number' => '4100',
        ]);

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('tax-accounts')
            ->withData([
                'type' => 'tax-accounts',
                'id' => (string) $taxAccount->getKey(),
                'attributes' => [
                    'accountNumber' => '4100',
                    'description' => 'Updated description',
                ],
                'relationships' => [
                    'club' => ['data' => ['type' => 'clubs', 'id' => (string) $club->getKey()]],
                ],
            ])
            ->patch('/api/v1/tax-accounts/' . $taxAccount->getKey());

        $response->assertOk();
        $this->assertDatabaseHas('tax_accounts', [
            'id' => $taxAccount->getKey(),
            'description' => 'Updated description',
        ]);
    }

    private function createTaxAccount(Club $club, string $accountNumber)
    {
        return $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('tax-accounts')
            ->withData([
                'type' => 'tax-accounts',
                'attributes' => [
                    'accountNumber' => $accountNumber,
                    'description' => 'Test account',
                ],
                'relationships' => [
                    'club' => ['data' => ['type' => 'clubs', 'id' => (string) $club->getKey()]],
                ],
            ])
            ->post('/api/v1/tax-accounts');
    }
}
