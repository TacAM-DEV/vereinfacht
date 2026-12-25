<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Updates of the instance: requested in the admin panel or started on
        // the server, carried out by scripts/update.sh on the host.
        Schema::create('server_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->index();
            $table->string('step')->nullable();
            $table->string('from_commit', 40)->nullable();
            $table->string('to_commit', 40)->nullable();
            $table->string('message', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        // Result of the last check for a newer version, one row.
        Schema::create('server_update_checks', function (Blueprint $table) {
            $table->id();
            $table->string('branch');
            $table->string('latest_commit', 40);
            $table->json('changes');
            $table->timestamp('checked_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_update_checks');
        Schema::dropIfExists('server_updates');
    }
};
