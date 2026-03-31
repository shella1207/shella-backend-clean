<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TgaRequest extends Model
{
    protected $fillable = [
        'label', //get, create, etc
        'model', //driver, order, etc
        'model_id', //id of the model (order_id, driver_id)
        'mode',
        'base_url',
        'endpoint',
        'payload',
        'response',
        'success',
        'error_code',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
        'success' => 'boolean',
    ];
}
