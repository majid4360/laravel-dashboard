<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Route;
use Livewire\Component;

class RouteList extends Component
{
    public string $search = '';

    public function render()
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => $r->methods()[0] === 'GET' && $r->getName())
            ->map(fn ($r) => [
                'name' => $r->getName(),
                'uri' => '/' . ltrim($r->uri(), '/'),
                'middleware' => implode(', ', array_filter($r->gatherMiddleware(), fn ($m) => is_string($m) && !in_array($m, ['web', 'api', 'throttle:60,1', 'cache.api']))),
            ])
            ->sortBy('name')
            ->values();

        if ($this->search) {
            $q = strtolower($this->search);
            $routes = $routes->filter(fn ($r) => str_contains(strtolower($r['name']), $q) || str_contains(strtolower($r['uri']), $q))->values();
        }

        return view('livewire.admin.route-list', compact('routes'));
    }
}
