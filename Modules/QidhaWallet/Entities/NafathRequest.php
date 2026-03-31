<?php

namespace Modules\QidhaWallet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NafathRequest extends Model
{
    use HasFactory;

    protected $primaryKey = 'request_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'request_id',
        'national_id',
        'status',
        'signed_file_path',
        'first_name_ar',
        'first_name_en',
        'middle_name_ar',
        'middle_name_en',
        'third_name_ar',
        'third_name_en',
        'last_name_ar',
        'last_name_en',
        'user_id',
    ];
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

     public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}

