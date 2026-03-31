<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class AllergyItem extends Pivot
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var arrays
     */
    protected $fillable = [
        'item_id',
        'allergy_id',
    ];

    protected $casts = [
        'id'=>'integer',
        'item_id'=>'integer',
        'allergy_id'=>'integer'
    ];
}
