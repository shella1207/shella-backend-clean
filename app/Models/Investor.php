<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Investor extends Model
{
    use HasFactory;
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'city',
        'nationality',
        'about_me',
        'amount',
        'status',
        'module_id',
        'zone_id',
        'father_name',
        'grandfather_name',
        'national_id',
        'birth_date',
        'region',
        'national_address_email',
        'bank_name',
        'iban',
        'is_completed',
        

    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * @param $query
     * @param $module_id
     * @return mixed
     */
    public function scopeModule($query, $module_id): mixed
    {
        return $query->where('module_id', $module_id);
    }

    public function scopeWithModuleType($query, $moduleType)
    {
        return $query->whereHas('module', function ($q) use ($moduleType) {
            $q->where('module_type', $moduleType);
        });
    }
}
