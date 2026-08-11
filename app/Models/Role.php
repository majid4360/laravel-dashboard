<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_super_admin',
    ];

    protected function casts(): array
    {
        return [
            'is_super_admin' => 'boolean',
        ];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function hasAccess(string $routeName): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        $routes = app(\App\Services\Cache\CacheManager::class)->remember(
            'permission',
            "role.perms.{$this->id}",
            (int) \App\Models\CacheSetting::getValue('default_ttl', 300),
            fn () => $this->permissions()->pluck('route_name')->all()
        );

        return in_array($routeName, $routes, true);
    }
}
