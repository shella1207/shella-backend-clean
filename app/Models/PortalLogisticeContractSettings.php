<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortalLogisticeContractSettings extends Model
{
    use HasFactory;

    protected $table = 'portal_logistice_contract_settings';

    protected $fillable = [
        'motor_year',
        'motor_model',
        'rental_ownership_percentage',
        'selling_price',
        'rental_price',
    ];

    /**
     * Get or create the singleton settings record
     * Always refreshes from database to ensure latest values
     */
    public static function getSettings(): self
    {
        $settings = self::firstOrCreate(
            ['id' => 1],
            [
                'motor_year' => '2024',
                'motor_model' => 'بايك صيني',
                'rental_ownership_percentage' => '100',
                'selling_price' => 6600.00,
                'rental_price' => 660.00,
            ]
        );
        
        // Always refresh to get latest database values (not cached)
        return $settings->fresh();
    }
}
