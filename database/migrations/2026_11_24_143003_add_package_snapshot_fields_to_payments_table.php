<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('package_name')->after('wifi_package_id');
            $table->unsignedInteger('duration_minutes')->after('amount');
            $table->unsignedInteger('speed_mbps')->nullable();
            $table->unsignedBigInteger('data_limit_mb')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'package_name',
                'duration_minutes',
                'speed_mbps',
                'data_limit_mb',
            ]);
        });
    }
};

