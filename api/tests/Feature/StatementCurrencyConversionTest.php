<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\FinanceAccount;
use App\Models\Statement;
use App\Models\Transaction;
use App\Services\Statement\Parsers\CAMTParser;
use App\Services\Statement\Parsers\MT940Parser;
use Exception;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Both fixtures contain the same transactions: -100 booked on Friday,
 * 2026-11-20, and +50 booked on Sunday, 2026-11-22.
 */
class StatementCurrencyConversionTest extends TestCase
{
    private const ECB_URL = 'data-api.ecb.europa.eu/service/data/EXR/*';

    private FinanceAccount $financeAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $club = Club::factory()->create();
        $this->financeAccount = FinanceAccount::factory()->create(['club_id' => $club->id]);
    }

    public static function formats(): array
    {
        return [
            'MT940' => [MT940Parser::class, 'mt940-%s.sta'],
            'CAMT' => [CAMTParser::class, 'camt053-%s.xml'],
            // amounts of the transaction details in TxDtls/AmtDtls instead of TxDtls/Amt
            'CAMT 001.02' => [CAMTParser::class, 'camt053v02-%s.xml'],
        ];
    }

    private function import(string $parser, string $fixture, string $currency): array
    {
        return (new $parser($this->financeAccount))
            ->parse(base_path('tests/Fixtures/statements/'.sprintf($fixture, $currency)));
    }

    private function ecbCsv(array $ratesByDate): string
    {
        $csv = "KEY,FREQ,CURRENCY,CURRENCY_DENOM,EXR_TYPE,EXR_SUFFIX,TIME_PERIOD,OBS_VALUE,OBS_STATUS\n";

        foreach ($ratesByDate as $date => $rate) {
            $csv .= "EXR.D.USD.EUR.SP00.A,D,USD,EUR,SP00,A,{$date},{$rate},A\n";
        }

        return $csv;
    }

    #[DataProvider('formats')]
    public function test_usd_transactions_are_converted_to_eur_with_the_ecb_rate_of_the_booking_day(string $parser, string $fixture): void
    {
        Http::fake(function (Request $request) {
            // the rate of the last working day before (Friday) is used on a Sunday
            return Http::response($this->ecbCsv(
                $request['endPeriod'] === '2026-11-20'
                    ? ['2026-11-19' => '1.0992', '2026-11-20' => '1.0990']
                    : ['2026-11-19' => '1.0992', '2026-11-20' => '1.0800']
            ));
        });

        $this->assertSame(
            ['total_statements_created' => 2, 'total_statements_skipped' => 0],
            $this->import($parser, $fixture, 'usd'),
        );

        $transactions = Transaction::query()->orderBy('booked_at')->get();
        $this->assertCount(2, $transactions);

        // booked on Friday, 2026-11-20
        $this->assertSame('EUR', $transactions[0]->currency);
        $this->assertSame(-90.99, $transactions[0]->amount); // -100 / 1.099
        $this->assertSame('USD', $transactions[0]->original_currency);
        $this->assertSame(-100.0, $transactions[0]->original_amount);
        $this->assertSame(1.099, $transactions[0]->exchange_rate);

        // booked on Sunday, 2026-11-22
        $this->assertSame(46.3, $transactions[1]->amount); // 50 / 1.08
        $this->assertSame(50.0, $transactions[1]->original_amount);
        $this->assertSame(1.08, $transactions[1]->exchange_rate);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/EXR/D.USD.EUR.SP00.A')
            && $request['endPeriod'] === '2026-11-22'
            && $request['startPeriod'] === '2026-11-12');
    }

    public function test_the_api_returns_the_original_amount_and_the_exchange_rate(): void
    {
        Http::fake([self::ECB_URL => Http::response($this->ecbCsv(['2026-11-20' => '1.0990']))]);

        $this->import(MT940Parser::class, 'mt940-%s.sta', 'usd');
        $transaction = Transaction::query()->orderBy('booked_at')->first();

        $response = $this
            ->actingAs($this->financeAccount->club)
            ->jsonApi()
            ->expects('transactions')
            ->get("/api/v1/transactions/{$transaction->id}")
            ->assertOk();

        $attributes = $response->json('data.attributes');
        $this->assertSame('EUR', $attributes['currency']);
        $this->assertEquals(-90.99, $attributes['amount']);
        $this->assertEquals(-100, $attributes['originalAmount']);
        $this->assertSame('USD', $attributes['originalCurrency']);
        $this->assertEquals(1.099, $attributes['exchangeRate']);
    }

    #[DataProvider('formats')]
    public function test_eur_transactions_are_stored_without_conversion(string $parser, string $fixture): void
    {
        Http::preventStrayRequests();

        $this->import($parser, $fixture, 'eur');

        $transactions = Transaction::query()->orderBy('booked_at')->get();
        $this->assertCount(2, $transactions);
        $this->assertSame('EUR', $transactions[0]->currency);
        $this->assertSame(-100.0, $transactions[0]->amount);
        $this->assertNull($transactions[0]->original_currency);
        $this->assertNull($transactions[0]->original_amount);
        $this->assertNull($transactions[0]->exchange_rate);
    }

    #[DataProvider('formats')]
    public function test_import_fails_without_an_exchange_rate_and_creates_no_incomplete_statement(string $parser, string $fixture): void
    {
        $rateAvailable = false;
        Http::fake([self::ECB_URL => function () use (&$rateAvailable) {
            return $rateAvailable
                ? Http::response($this->ecbCsv(['2026-11-20' => '1.0990']))
                : Http::response('No results found.', 404);
        }]);

        try {
            $this->import($parser, $fixture, 'usd');
            $this->fail('The import should fail without an exchange rate.');
        } catch (Exception $exception) {
            $this->assertStringContainsString('No ECB exchange rate for USD', $exception->getMessage());
        }

        $this->assertSame(0, Statement::count());
        $this->assertSame(0, Transaction::count());

        // a later import (e.g. once the rate is available) is not skipped
        $rateAvailable = true;

        $this->assertSame(2, $this->import($parser, $fixture, 'usd')['total_statements_created']);
    }
}
