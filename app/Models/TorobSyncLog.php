<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TorobSyncLog extends Model
{
    protected $table = 'torob_sync_logs';

    protected $fillable = [
        'direction',
        'endpoint',
        'status',
        'records',
        'error',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'records' => 'integer',
            'meta' => 'array',
        ];
    }

    public const DIRECTION_IN = 'in';
    public const DIRECTION_OUT = 'out';
}