<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportFile extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';

    protected $fillable = [
        'file_unique_id','file_name', 'file_path', 'added_date',
    ];
}
