<?php

namespace Database\Factories;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $valuedAt = $this->faker->dateTimeBetween('-1 year', 'now');
        $bookedAt = $valuedAt->modify('+' . $this->faker->numberBetween(0, 2) . ' days');

        return [
            'title' => $this->faker->sentence(),
            'description' => $this->faker->text(50),
            'gvc' => 105,
            'bank_iban' => $this->faker->iban(),
            'bank_account_holder' => $this->faker->name(),
            // amounts are always stored in EUR, see inForeignCurrency()
            'currency' => 'EUR',
            'amount' => $this->faker->randomFloat(2, -1000, 1000),
            'valued_at' => $valuedAt,
            'booked_at' => $bookedAt,
        ];
    }

    /**
     * Like an imported transaction in another currency (#9): `amount` stays
     * the EUR amount, the original amount and the exchange rate are added.
     * Applied after the overrides of create(), so it fits a given amount.
     *
     * @param  int  $percentage  share of the transactions that get a foreign currency
     */
    public function inForeignCurrency(int $percentage = 100, string $currency = 'DKK', float $rate = 7.45): static
    {
        return $this->afterMaking(function (Transaction $transaction) use ($percentage, $currency, $rate) {
            if (! $this->faker->boolean($percentage)) {
                return;
            }

            $transaction->original_currency = $currency;
            $transaction->original_amount = round($transaction->amount * $rate, 2);
            $transaction->exchange_rate = $rate;
        });
    }
}
