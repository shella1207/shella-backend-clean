<?php

namespace App\Models;

use App\CentralLogics\Helpers;
use App\Models\Storage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;

class BusinessSetting extends Model
{
    /**
     * aziz: SECURITY FIX - Removed $guarded=['id'], kept explicit $fillable 🔒
     */
    protected $fillable = [
        'key',
        'value',
    ];
    public function storage()
    {
        return $this->morphMany(Storage::class, 'data');
    }
    public function translations()
    {
        return $this->morphMany(Translation::class, 'translationable');
    }

    // aziz: FLUTTER TEAM RESPONSE - REMOVED storage global scope 🔥
    // This was causing 103 queries to storages table (one per BusinessSetting accessed)
    // Flutter team approved removal - storage should only be loaded when explicitly needed
    // Use ->with('storage') explicitly when storage relationship is actually required
    protected static function booted(): void
    {
        // aziz: REMOVED global scope - was causing N+1 queries 💀
        // static::addGlobalScope('storage', function ($builder) {
        //     $builder->with('storage');
        // });
    }

    protected static function boot()
    {
        parent::boot();
        static::saved(function ($model) {
            $value = Helpers::getDisk();

            DB::table('storages')->updateOrInsert([
                'data_type' => get_class($model),
                'data_id' => $model->id,
            ], [
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

}
