<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationActivity extends Model
{
    use HasFactory;

     protected $fillable = [
        'user_id',
        'session_id',
        'status',
        'type',
        'form_data',
        'exit_reason',
    ];

    protected $casts = [
        'form_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }



    
}
