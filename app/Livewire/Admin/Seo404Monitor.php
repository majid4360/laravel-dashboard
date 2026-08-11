<?php

namespace App\Livewire\Admin;

use App\Models\Seo404Log;
use App\Models\SeoRedirect;
use Livewire\Component;
use Livewire\WithPagination;

class Seo404Monitor extends Component
{
    use WithPagination;

    public string $search = '';

    public function createRedirect(int $id): void
    {
        $log = Seo404Log::findOrFail($id);
        SeoRedirect::updateOrCreate(
            ['old_url' => $log->url],
            ['new_url' => null, 'status_code' => '410', 'is_active' => true]
        );
        session()->flash('message', 'Redirect created for ' . $log->url . '. Set a target URL in the Redirect Manager.');
    }

    public function delete(int $id): void
    {
        Seo404Log::findOrFail($id)->delete();
    }

    public function clearAll(): void
    {
        Seo404Log::query()->delete();
        session()->flash('message', 'All 404 logs cleared.');
    }

    public function render()
    {
        $logs = Seo404Log::when($this->search, fn ($q) => $q->where('url', 'like', '%' . $this->search . '%'))
            ->orderByDesc('hit_count')
            ->paginate(15);

        return view('livewire.admin.seo404-monitor', ['logs' => $logs]);
    }
}
