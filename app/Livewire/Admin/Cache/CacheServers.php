<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheServer;
use Livewire\Component;

class CacheServers extends Component
{
    use CacheActions;

    public ?int $editId = null;
    public string $name = '';
    public string $hostname = '';
    public string $baseUrl = '';
    public string $apiToken = '';
    public string $driver = '';

    public function create(): void
    {
        $this->resetForm();
        $this->editId = 0;
    }

    public function edit(int $id): void
    {
        $server = CacheServer::findOrFail($id);
        $this->editId = $id;
        $this->name = $server->name;
        $this->hostname = $server->hostname ?? '';
        $this->baseUrl = $server->base_url ?? '';
        $this->apiToken = $server->api_token ?? '';
        $this->driver = $server->driver ?? '';
    }

    public function save(): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        $this->validate(['name' => 'required|string|max:255']);

        CacheServer::updateOrCreate(
            ['id' => $this->editId ?: null],
            [
                'name' => $this->name,
                'hostname' => $this->hostname,
                'base_url' => $this->baseUrl,
                'api_token' => $this->apiToken,
                'driver' => $this->driver,
            ]
        );
        $this->resetForm();
        $this->toast('Server saved.');
    }

    public function delete(int $id): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        CacheServer::findOrFail($id)->delete();
        $this->toast('Server removed.');
    }

    public function clearOn(CacheServer $server): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        if ($server->is_current) {
            $result = $this->cache()->clearAll();
            $this->toastResult('Cleared all caches on ' . $server->name, $result);
            return;
        }
        $this->toast('Remote clearing is only available for servers with a configured base URL + token.', 'warning');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->editId = null;
        $this->name = '';
        $this->hostname = gethostname();
        $this->baseUrl = '';
        $this->apiToken = '';
        $this->driver = '';
    }

    public function render()
    {
        $servers = CacheServer::orderBy('name')->get();
        return view('livewire.admin.cache.cache-servers', compact('servers'));
    }
}
