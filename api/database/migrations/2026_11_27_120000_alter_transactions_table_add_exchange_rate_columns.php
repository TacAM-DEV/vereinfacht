<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set when a transaction in another currency was converted to EUR on
        // import: `amount` and `currency` hold the EUR values, these columns
        // the values from the bank statement and the applied rate.
        Schema::table('transactions', function (Blueprint $table) {
            $table->integer('original_amount')->nullable()->after('amount');
            $table->string('original_currency', 3)->nullable()->after('original_amount');
            $table->decimal('exchange_rate', 16, 6)->nullable()->after('original_currency');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['original_amount', 'original_currency', 'exchange_rate']);
        });
    }
};
