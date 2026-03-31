<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
    ];

    public function translations()
    {
        return $this->morphMany(Translation::class, 'translationable');
    }

    public function storage()
    {
        return $this->morphOne(Storage::class, 'data');
    }
}
