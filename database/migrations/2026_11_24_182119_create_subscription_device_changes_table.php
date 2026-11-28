<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_device_changes', function (Blueprint $table) {
            $table->id();

            // Subscription being transferred
            $table->foreignId('subscription_id')
                ->constrained()
                ->restrictOnDelete();

            // Previous and replacement devices
            $table->string('old_mac_address', 17);
            $table->string('new_mac_address', 17);

            // pending, completed, rejected or failed
            $table->string('status', 30)->default('pending');

            // Optional explanation
            $table->text('reason')->nullable();
            $table->text('failure_reason')->nullable();

            // Transfer timestamps
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['subscription_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_device_changes');
    }
};
