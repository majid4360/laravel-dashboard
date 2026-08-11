<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seo404Log extends Model
{
    protected $table = 'seo_404_logs';

    protected $fillable = ['url', 'referrer', 'ip', 'user_agent', 'hit_count'];

    protected function casts(): array
    {
        return [
            'hit_count' => 'integer',
        ];
    }

    public static function record(string $url, ?string $referrer = null, ?string $ip = null, ?string $userAgent = null): void
    {
        $log = static::where('url', $url)->first();
        if ($log) {
            $log->increment('hit_count');
        } else {
            static::create([
                'url' => $url,
                'referrer' => $referrer,
                'ip' => $ip,
                'user_agent' => $userAgent,
            ]);
        }
    }
}
