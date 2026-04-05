<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalysisResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'algorithm_type',
        'parameters',
        'execution_time',
        'memory_usage',
        'rules_found',
    ];

    protected $casts = [
        'parameters' => 'array',
        'rules_found' => 'array',
    ];
}
