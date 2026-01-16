<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuperloopWebhook extends Model
{
    use HasFactory;

    protected $fillable = [
		'service_id',
        'order_id',
        'event_type',
    	'notification_id',
        'notification_model',
        'notification_type',
        'payload',
    ];

	protected $casts = [
    	'payload' => 'array',
	];

}
