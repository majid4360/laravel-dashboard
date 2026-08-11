<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PwaUsage extends Model
{
    protected $table = 'pwa_usage';

    protected $fillable = [
        'installation_id', 'event', 'path', 'device_type', 'os', 'browser',
        'country', 'language', 'screen_resolution', 'app_version', 'data', 'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function installation(): BelongsTo
    {
        return $this->belongsTo(PwaInstallation::class, 'installation_id');
    }
}
