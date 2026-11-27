<?php

namespace App\Services\Statement\Parsers;

use App\Models\FinanceAccount;
use App\Services\ExchangeRates\EcbExchangeRates;
use DateTimeInterface;
use App\Services\Statement\Parsers\Contracts\StatementParserInterface;

abstract class BaseStatementParser implements StatementParserInterface
{
    protected array $actionStats = [
        'total_statements_created' => 0,
        'total_statements_skipped' => 0,
    ];

    public function __construct(
        protected FinanceAccount $financeAccount
    ) {}

    protected function incrementCreated(): void
    {
        $this->actionStats['total_statements_created']++;
    }

    protected function incrementSkipped(): void
    {
        $this->actionStats['total_statements_skipped']++;
    }

    /**
     * Amounts are stored in EUR. Other currencies are converted with the ECB
     * reference rate of the booking day, the original amount and the rate are
     * kept.
     *
     * @return array the amount attributes of a transaction
     */
    protected function convertToEur(float $amount, string $currency, DateTimeInterface $bookingDate): array
    {
        $currency = strtoupper($currency);

        if ($currency === 'EUR') {
            return ['currency' => 'EUR', 'amount' => $amount];
        }

        $rate = app(EcbExchangeRates::class)->rateFor($currency, $bookingDate);

        return [
            'currency' => 'EUR',
            'amount' => round($amount / $rate, 2),
            'original_currency' => $currency,
            'original_amount' => $amount,
            'exchange_rate' => $rate,
        ];
    }

    protected function getStats(): array
    {
        return $this->actionStats;
    }
}
