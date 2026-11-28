<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\FinanceAccount;
use App\Models\Statement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use DatabaseTransactions;

    private function createTransactions(Club $club, int $count = 1)
    {
        $financeAccount = FinanceAccount::factory()->create(['club_id' => $club->getKey()]);
        $statement = Statement::factory()->create([
            'club_id' => $club->getKey(),
            'finance_account_id' => $financeAccount->getKey(),
        ]);

        return Transaction::factory($count)->create(['statement_id' => $statement->getKey()]);
    }

    public function test_club_can_only_get_own_transactions(): void
    {
        $club = Club::factory()->create();
        $transactions = $this->createTransactions($club, 2);
        $otherTransaction = $this->createTransactions(Club::factory()->create())->first();

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('transactions')
            ->get('/api/v1/transactions')
            ->assertOk()
            ->assertFetchedMany($transactions);

        $this->assertNotContains(
            (string) $otherTransaction->getKey(),
            collect($response->json('data'))->pluck('id')->all(),
        );
    }

    public function test_club_cannot_get_a_transaction_of_another_club(): void
    {
        $club = Club::factory()->create();
        $otherTransaction = $this->createTransactions(Club::factory()->create())->first();

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('transactions')
            ->get("/api/v1/transactions/{$otherTransaction->getKey()}");

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_admin_user_can_get_own_club_transactions_only(): void
    {
        $user = User::factory()->create();
        $club = Club::factory()->create();
        $transaction = $this->createTransactions($club)->first();
        $otherTransaction = $this->createTransactions(Club::factory()->create())->first();

        setPermissionsTeamId($club);
        $user->assignRole('club admin');

        $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('transactions')
            ->get("/api/v1/transactions/{$transaction->getKey()}")
            ->assertFetchedOne($transaction);

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('transactions')
            ->get("/api/v1/transactions/{$otherTransaction->getKey()}");

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_transactions_cannot_be_created_or_changed_via_the_api(): void
    {
        $club = Club::factory()->create();
        $transaction = $this->createTransactions($club)->first();

        $this
            ->actingAs($club)
            ->jsonApi()
            ->withData([
                'type' => 'transactions',
                'attributes' => ['title' => 'New', 'amount' => '1', 'currency' => 'EUR'],
            ])
            ->post('/api/v1/transactions')
            ->assertStatus(405);

        $this
            ->actingAs($club)
            ->jsonApi()
            ->withData([
                'type' => 'transactions',
                'id' => (string) $transaction->getKey(),
                'attributes' => ['title' => 'Changed'],
            ])
            ->patch("/api/v1/transactions/{$transaction->getKey()}")
            ->assertStatus(405);

        $this->assertDatabaseMissing('transactions', ['title' => 'Changed']);
    }

    public function test_fake_transactions_in_a_foreign_currency_keep_the_amount_in_eur(): void
    {
        $club = Club::factory()->create();
        $statement = $this->createTransactions($club)->first()->statement;

        $transaction = Transaction::factory()
            ->inForeignCurrency()
            ->create(['amount' => -10, 'statement_id' => $statement->getKey()])
            ->fresh();

        $this->assertSame('EUR', $transaction->currency);
        $this->assertSame(-10.0, $transaction->amount);
        $this->assertSame('DKK', $transaction->original_currency);
        $this->assertSame(-74.5, $transaction->original_amount);
        $this->assertSame(7.45, $transaction->exchange_rate);

        $this->assertNull(Transaction::factory()->create(['statement_id' => $statement->getKey()])->fresh()->original_currency);
    }
}
