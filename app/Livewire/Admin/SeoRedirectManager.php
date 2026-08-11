<?php

namespace App\Livewire\Admin;

use App\Models\SeoRedirect;
use Livewire\Component;
use Livewire\WithPagination;

class SeoRedirectManager extends Component
{
    use WithPagination;

    public string $oldUrl = '';
    public string $newUrl = '';
    public string $statusCode = '301';
    public string $search = '';
    public ?int $editingId = null;

    public const CODES = [
        '301' => '301 - Permanent',
        '302' => '302 - Temporary',
        '307' => '307 - Temporary',
        '410' => '410 - Gone',
        '451' => '451 - Unavailable',
    ];

    public function save(): void
    {
        $this->validate([
            'oldUrl' => 'required|string|max:255',
        ]);

        if ($this->editingId) {
            SeoRedirect::findOrFail($this->editingId)->update([
                'old_url' => $this->normalize($this->oldUrl),
                'new_url' => in_array($this->statusCode, ['410', '451']) ? null : $this->newUrl,
                'status_code' => $this->statusCode,
            ]);
        } else {
            SeoRedirect::updateOrCreate(
                ['old_url' => $this->normalize($this->oldUrl)],
                [
                    'new_url' => in_array($this->statusCode, ['410', '451']) ? null : $this->newUrl,
                    'status_code' => $this->statusCode,
                    'is_active' => true,
                ]
            );
        }

        $this->resetForm();
        session()->flash('message', 'Redirect saved.');
    }

    public function edit(int $id): void
    {
        $redirect = SeoRedirect::findOrFail($id);
        $this->editingId = $id;
        $this->oldUrl = $redirect->old_url;
        $this->newUrl = $redirect->new_url ?? '';
        $this->statusCode = $redirect->status_code;
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->oldUrl = '';
        $this->newUrl = '';
        $this->statusCode = '301';
    }

    public function toggleActive(int $id): void
    {
        $r = SeoRedirect::findOrFail($id);
        $r->update(['is_active' => !$r->is_active]);
    }

    public function delete(int $id): void
    {
        SeoRedirect::findOrFail($id)->delete();
        session()->flash('message', 'Redirect deleted.');
    }

    private function normalize(string $url): string
    {
        $url = trim($url);
        if (!str_starts_with($url, '/')) {
            $url = '/' . $url;
        }
        return $url;
    }

    public function render()
    {
        $redirects = SeoRedirect::when($this->search, fn ($q) => $q->where('old_url', 'like', '%' . $this->search . '%')->orWhere('new_url', 'like', '%' . $this->search . '%'))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.seo-redirect-manager', [
            'redirects' => $redirects,
            'codes' => self::CODES,
        ]);
    }
}
