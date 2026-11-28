<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('reconciliation_attempts')
                ->default(0)
                ->after('activation_attempted_at');

            $table->timestamp('last_reconciled_at')
                ->nullable()
                ->after('reconciliation_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'reconciliation_attempts',
                'last_reconciled_at',
            ]);
        });
    }
};
