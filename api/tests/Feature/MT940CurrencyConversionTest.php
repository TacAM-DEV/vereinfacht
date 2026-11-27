<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\FinanceAccount;
use App\Models\Statement;
use App\Models\Transaction;
use App\Services\Statement\Parsers\MT940Parser;
use Exception;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MT940CurrencyConversionTest extends TestCase
{
    private const ECB_URL = 'data-api.ecb.europa.eu/service/data/EXR/*';

    private FinanceAccount $financeAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $club = Club::factory()->create();
        $this->financeAccount = FinanceAccount::factory()->create(['club_id' => $club->id]);
    }

    private function import(string $fixture): array
    {
        return (new MT940Parser($this->financeAccount))
            ->parse(base_path("tests/Fixtures/statements/{$fixture}"));
    }

    private function ecbCsv(array $ratesByDate): string
    {
        $csv = "KEY,FREQ,CURRENCY,CURRENCY_DENOM,EXR_TYPE,EXR_SUFFIX,TIME_PERIOD,OBS_VALUE,OBS_STATUS\n";

        foreach ($ratesByDate as $date => $rate) {
            $csv .= "EXR.D.USD.EUR.SP00.A,D,USD,EUR,SP00,A,{$date},{$rate},A\n";
        }

        return $csv;
    }

    public function test_usd_transactions_are_converted_to_eur_with_the_ecb_rate_of_the_booking_day(): void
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
            $this->import('mt940-usd.sta'),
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

    public function test_eur_transactions_are_stored_without_conversion(): void
    {
        Http::preventStrayRequests();

        $this->import('mt940-eur.sta');

        $transactions = Transaction::query()->orderBy('booked_at')->get();
        $this->assertCount(2, $transactions);
        $this->assertSame('EUR', $transactions[0]->currency);
        $this->assertSame(-100.0, $transactions[0]->amount);
        $this->assertNull($transactions[0]->original_currency);
        $this->assertNull($transactions[0]->original_amount);
        $this->assertNull($transactions[0]->exchange_rate);
    }

    public function test_import_fails_without_an_exchange_rate_and_creates_no_incomplete_statement(): void
    {
        $rateAvailable = false;
        Http::fake([self::ECB_URL => function () use (&$rateAvailable) {
            return $rateAvailable
                ? Http::response($this->ecbCsv(['2026-11-20' => '1.0990']))
                : Http::response('No results found.', 404);
        }]);

        try {
            $this->import('mt940-usd.sta');
            $this->fail('The import should fail without an exchange rate.');
        } catch (Exception $exception) {
            $this->assertStringContainsString('No ECB exchange rate for USD', $exception->getMessage());
        }

        $this->assertSame(0, Statement::count());
        $this->assertSame(0, Transaction::count());

        // a later import (e.g. once the rate is available) is not skipped
        $rateAvailable = true;

        $this->assertSame(2, $this->import('mt940-usd.sta')['total_statements_created']);
    }
}
