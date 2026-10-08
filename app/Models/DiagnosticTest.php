<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiagnosticTest extends Model{
    use HasFactory;
    protected $table = 'diagnostics_tests';

    protected $fillable = [
        'service_id',
        'test_type',
        'started_date',
        'ended_date',
        'status',
        'result_json',
        'actioned_user',
        'request_id',
        'tenant_id',
        'carrier',
    ];

}
