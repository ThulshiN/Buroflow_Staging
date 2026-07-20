<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailDetail extends Model
{
    use HasFactory;

    protected $table = 'email_details';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'order_id',
        'email_sub',
        'email_address',
        'created_at_email'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'created_at_email' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
}
