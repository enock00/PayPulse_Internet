<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('payment_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('wifi_package_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('mac_address', 17)->nullable();

            $table->string('status', 30)
                ->default('pending_activation');

            $table->timestamp('starts_at')->nullable();

            $table->timestamp('expires_at')->nullable();

            $table->index('mac_address');

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['payment_id']);
            $table->dropForeign(['wifi_package_id']);

            $table->dropUnique(['payment_id']);

            $table->dropIndex(['mac_address']);
            $table->dropIndex(['status', 'expires_at']);

            $table->dropColumn([
                'customer_id',
                'payment_id',
                'wifi_package_id',
                'mac_address',
                'status',
                'starts_at',
                'expires_at',
            ]);
        });
    }
};

