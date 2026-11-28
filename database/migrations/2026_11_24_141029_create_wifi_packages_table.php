<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wifi_packages', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();

            $table->decimal('price', 10, 2);

            // Duration of internet access in minutes
            $table->unsignedInteger('duration_minutes');

            // Internet speed in Mbps
            $table->unsignedInteger('speed_mbps')->nullable();

            // Data allowance in megabytes; null means unlimited
            $table->unsignedBigInteger('data_limit_mb')->nullable();

            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wifi_packages');
    }
};
