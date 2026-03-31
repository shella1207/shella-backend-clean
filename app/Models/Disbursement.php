<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Disbursement extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'created_for',
        'description',
        'status',
        'title',
        'total_amount',
    ];
    public function details()
    {
        return $this->hasMany(DisbursementDetails::class);
    }
}
