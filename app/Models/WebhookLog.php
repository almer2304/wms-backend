<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookLog extends Model
{
    protected $table = 'webhook_log';
    protected $guarded = ['id'];
    
    protected $casts = [
        'payload' => 'array',
    ];
}
