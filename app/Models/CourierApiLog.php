<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourierApiLog extends Model
{
    /** @use HasFactory<\Database\Factories\CourierApiLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'courier',
        'endpoint',
        'request',
        'response',
        'status_code',
        'duration_ms',
        'success',
    ];

    protected function casts(): array
    {
        return [
            'request' => 'array',
            'response' => 'array',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'success' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
