<?php

namespace App\Services\Statement\Parsers;

use Exception;
use Throwable;
use Jejik\MT940\Reader;
use App\Models\Statement;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Jejik\MT940\StatementInterface;
use Jejik\MT940\TransactionInterface;
use App\Classes\StatementIdentifierGenerator;
use App\Services\ExchangeRates\EcbExchangeRates;
use App\Services\Statement\Parsers\Extensions\VRBankParser;

class MT940Parser extends BaseStatementParser
{

    public function canParse(string $content): bool
    {
        return str_contains($content, ':20:') || str_contains($content, ':25:');
    }

    public function parse(string $filePath): array
    {
        try {
            $content = trim(file_get_contents($filePath));
            $reader = new Reader();
            $parsers = $reader->getDefaultParsers() + [
                'Volksbank' => VRBankParser::class,
            ];
            $reader->addParsers($parsers);

            $statements = $reader->getStatements($content);
        } catch (Throwable $th) {
            throw new Exception('Failed to parse the MT940 statement file: ' . $th->getMessage());
        }

        foreach ($statements as $parsedStatement) {
            try {
                // all or nothing: a statement without its transactions would be
                // skipped as a duplicate when the file is imported again
                DB::transaction(fn () => $this->createStatementWithTransactions($parsedStatement));
            } catch (Throwable $th) {
                throw new Exception('Failed to create statement – possibly invalid data format:' . $th->getMessage());
            }
        }

        return $this->getStats();
    }

    protected function createStatementWithTransactions(StatementInterface $parsedStatement): void
    {
        $sharedStatementData = [
            'date' => $parsedStatement->getClosingBalance()->getDate(),
            'finance_account_id' => $this->financeAccount->id,
            'club_id' => $this->financeAccount->club_id,
        ];
        $currency = strtoupper($parsedStatement->getClosingBalance()->getCurrency() ?: 'EUR');

        $collectiveTransfers = [];

        foreach ($parsedStatement->getTransactions() as $transaction) {
            if ($transaction->getGVC() === '191') {
                $collectiveTransferId = $transaction->getKref();
                $collectiveTransfers[$collectiveTransferId][] = $transaction;
                continue;
            }

            $statementIdentifier = StatementIdentifierGenerator::generate(
                $sharedStatementData['date'],
                $transaction->getAmount(),
                $transaction->getDescription()
            );

            $statement = Statement::firstOrCreate([
                'identifier' => $statementIdentifier,
                'statement_type' => $this->isUnsupportedCollectiveTransfer($transaction) ? 'collective' : 'individual',
            ], $sharedStatementData);

            if ($statement->wasRecentlyCreated === false) {
                $this->incrementSkipped();
                continue;
            }

            $this->incrementCreated();

            $this->createTransaction($statement, $transaction, $currency);
        }

        foreach ($collectiveTransfers as $key => $transactions) {
            $statementIdentifier = StatementIdentifierGenerator::generate(
                $sharedStatementData['date'],
                array_sum(array_map(fn($transaction) => $transaction->getAmount(), $transactions)),
                $key
            );

            $statement = Statement::firstOrCreate([
                'identifier' => $statementIdentifier,
                'statement_type' => 'collective',
            ], $sharedStatementData);

            if ($statement->wasRecentlyCreated === false) {
                $this->incrementSkipped();
                continue;
            }

            $this->incrementCreated();

            foreach ($transactions as $transaction) {
                $this->createTransaction($statement, $transaction, $currency);
            }
        }
    }

    protected function createTransaction(Statement $statement, TransactionInterface $transaction, string $currency): void
    {
        Transaction::create([
            'title' => $this->toUtf8($transaction->getTxText()) ??
                $this->extractTitleFromDescription($this->toUtf8($transaction->getDescription())),
            'description' => $this->toUtf8($transaction->getSvwz() ?? $this->toUtf8($transaction->getDescription())),
            'gvc' => (int) $transaction->getGVC(),
            'bank_iban' => $this->toUtf8($transaction->getIBAN()),
            'bank_account_holder' => $this->toUtf8($transaction->getAccountHolder()) ??
                $this->extractAccountHolderFromDescription($this->toUtf8($transaction->getDescription())),
            'statement_id' => $statement->id,
            ...$this->amountInEur($statement, $transaction, $currency),
            'valued_at' => $transaction->getValueDate(),
            'booked_at' => $transaction->getBookDate(),
        ]);
    }

    /**
     * Amounts are stored in EUR. Other currencies are converted with the ECB
     * reference rate of the booking day, the original amount and the rate are
     * kept.
     */
    protected function amountInEur(Statement $statement, TransactionInterface $transaction, string $currency): array
    {
        $amount = $transaction->getAmount();

        if ($currency === 'EUR') {
            return ['currency' => 'EUR', 'amount' => $amount];
        }

        $date = $transaction->getBookDate() ?? $transaction->getValueDate() ?? $statement->date;
        $rate = app(EcbExchangeRates::class)->rateFor($currency, $date);

        return [
            'currency' => 'EUR',
            'amount' => round($amount / $rate, 2),
            'original_currency' => $currency,
            'original_amount' => $amount,
            'exchange_rate' => $rate,
        ];
    }

    protected function isUnsupportedCollectiveTransfer(TransactionInterface $transaction): bool
    {
        $collectiveTransferGVCs = [
            "188",
            "189",
            "192",
            "194",
            "195",
            "196",
            "197"
        ];

        return in_array($transaction->getGVC() ?? '', $collectiveTransferGVCs, true);
    }

    protected function toUtf8(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        return mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1, Windows-1252');
    }

    protected function extractTitleFromDescription(?string $description): string
    {
        if ($description === null) {
            return '';
        }

        if (preg_match('/00(.*?)\?/', $description, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }

    protected function extractAccountHolderFromDescription(?string $description): string
    {
        if ($description === null) {
            return '';
        }
        if (preg_match('/20(.*?)\?21/', $description, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }
}
