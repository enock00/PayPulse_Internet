<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Customer and package relationships
            $table->foreignId('customer_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('wifi_package_id')
                ->constrained('wifi_packages')
                ->restrictOnDelete();

            // Internal transaction reference
            $table->string('reference')->unique();

            // Payment details
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('KES');
            $table->string('phone_number', 15);

            // Payment provider information
            $table->string('payment_method')->default('mpesa');
            $table->string('provider')->default('daraja');

            $table->string('merchant_request_id')->nullable()->index();
            $table->string('checkout_request_id')->nullable()->unique();
            $table->string('mpesa_receipt_number')->nullable()->unique();

            // Payment and activation are separate processes
            $table->string('status')->default('pending')->index();
            $table->string('activation_status')->default('pending')->index();

            // Gateway response information
            $table->string('result_code')->nullable();
            $table->text('result_description')->nullable();

            // Transaction timestamps
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('activation_attempted_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            // Additional gateway information
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};