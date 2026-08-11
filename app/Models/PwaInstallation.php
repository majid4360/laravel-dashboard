<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PwaInstallation extends Model
{
    protected $fillable = [
        'user_id', 'device_name', 'browser', 'os', 'device_type', 'country', 'language',
        'screen_resolution', 'app_version', 'install_source', 'status',
        'installed_at', 'last_active_at', 'uninstalled_at', 'token',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime',
            'last_active_at' => 'datetime',
            'uninstalled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PwaInstallation $installation) {
            if (!$installation->token) {
                $installation->token = Str::random(64);
            }
            if (!$installation->installed_at) {
                $installation->installed_at = now();
            }
            if (!$installation->last_active_at) {
                $installation->last_active_at = now();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function usage(): HasMany
    {
        return $this->hasMany(PwaUsage::class, 'installation_id');
    }
}
