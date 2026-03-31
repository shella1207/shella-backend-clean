<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PortalLogisticeContractSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\PortalLogisticeContractSettings::firstOrCreate(
            ['id' => 1],
            [
                'motor_year' => '2024',
                'motor_model' => 'بايك صيني',
                'rental_ownership_percentage' => '100',
            ]
        );
    }
}
