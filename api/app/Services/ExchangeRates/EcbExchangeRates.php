<?php

namespace App\Services\ExchangeRates;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Euro foreign exchange reference rates of the European Central Bank
 * (https://data.ecb.europa.eu/help/api/data), given as 1 EUR = rate × currency.
 */
class EcbExchangeRates
{
    private const URL = 'https://data-api.ecb.europa.eu/service/data/EXR/D.%s.EUR.SP00.A';

    // The ECB publishes rates on TARGET working days only, so for weekends
    // and holidays the rate of the last working day before is used.
    private const LOOKBACK_DAYS = 10;

    /**
     * The reference rate for the currency on the given day or the last
     * working day before.
     */
    public function rateFor(string $currency, DateTimeInterface $date): float
    {
        $currency = strtoupper($currency);
        $day = CarbonImmutable::instance($date)->startOfDay();
        $cacheKey = "ecb-exchange-rate:{$currency}:{$day->toDateString()}";

        if (($rate = Cache::get($cacheKey)) !== null) {
            return $rate;
        }

        $rate = $this->fetchRate($currency, $day);

        // the rate of today may not be published yet, a past day is final
        if ($day->isBefore(CarbonImmutable::today())) {
            Cache::forever($cacheKey, $rate);
        }

        return $rate;
    }

    private function fetchRate(string $currency, CarbonImmutable $day): float
    {
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new RuntimeException("Invalid currency code \"{$currency}\".");
        }

        $response = Http::timeout(15)->get(sprintf(self::URL, $currency), [
            'startPeriod' => $day->subDays(self::LOOKBACK_DAYS)->toDateString(),
            'endPeriod' => $day->toDateString(),
            'format' => 'csvdata',
        ]);

        // the API answers 404 if there is no rate for the currency and period
        if ($response->failed() && $response->status() !== 404) {
            throw new RuntimeException(
                "Could not load the ECB exchange rate for {$currency} (HTTP {$response->status()})."
            );
        }

        $rates = $response->successful() ? $this->parseCsv($response->body()) : [];
        ksort($rates);
        $rate = end($rates);

        if ($rate === false) {
            throw new RuntimeException(
                "No ECB exchange rate for {$currency} on or before {$day->toDateString()}."
            );
        }

        return $rate;
    }

    /**
     * @return array<string, float> rates by date (Y-m-d)
     */
    private function parseCsv(string $csv): array
    {
        $lines = array_values(array_filter(preg_split('/\r?\n/', trim($csv))));
        $header = str_getcsv(array_shift($lines) ?? '');
        $dateColumn = array_search('TIME_PERIOD', $header, true);
        $rateColumn = array_search('OBS_VALUE', $header, true);

        if ($dateColumn === false || $rateColumn === false) {
            throw new RuntimeException('Unexpected response format of the ECB exchange rate API.');
        }

        $rates = [];

        foreach ($lines as $line) {
            $row = str_getcsv($line);

            if (is_numeric($row[$rateColumn] ?? null) && (float) $row[$rateColumn] > 0) {
                $rates[$row[$dateColumn]] = (float) $row[$rateColumn];
            }
        }

        return $rates;
    }
}
