<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoRedirect extends Model
{
    protected $fillable = ['old_url', 'new_url', 'status_code', 'hit_count', 'is_active'];

    protected function casts(): array
    {
        return [
            'hit_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hit(): void
    {
        $this->increment('hit_count');
    }
}
