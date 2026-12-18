<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostureSession extends Model
{
    protected $fillable = [
        'posture_label', 'confidence', 'duration_seconds', 'features', 'method'
    ];

    protected $casts = [
        'features' => 'array',
        'confidence' => 'float',
    ];
}
