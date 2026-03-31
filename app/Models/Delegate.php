<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Delegate extends Model
{
    use HasFactory;

    protected $fillable = ['user_id','status','f_name','l_name','mobile','id_photo']; 
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
    
     public function coupon()
    {
        return $this->hasMany(\App\Models\Coupon::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeDeactivate($query)
    {
        return $query->where('status', 'deactivate');
    }
}
