<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\WifiPackage;

class WifiPackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Hourly Package',
                'slug' => 'hourly-package',
                'price' => 10,
                'duration_minutes' => 60,
                'speed_mbps' => 5,
                'data_limit_mb' => null,
                'description' => 'One hour of internet access.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => '3-Hour Package',
                'slug' => 'three-hour-package',
                'price' => 20,
                'duration_minutes' => 180,
                'speed_mbps' => 5,
                'data_limit_mb' => null,
                'description' => 'Three hours of internet access.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Daily Package',
                'slug' => 'daily-package',
                'price' => 50,
                'duration_minutes' => 1440,
                'speed_mbps' => 5,
                'data_limit_mb' => null,
                'description' => 'Twenty-four hours of internet access.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Weekly Package',
                'slug' => 'weekly-package',
                'price' => 250,
                'duration_minutes' => 10080,
                'speed_mbps' => 5,
                'data_limit_mb' => null,
                'description' => 'Seven days of internet access.',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($packages as $package) {
            WifiPackage::updateOrCreate(
                ['slug' => $package['slug']],
                $package
            );
        }
    }
}
