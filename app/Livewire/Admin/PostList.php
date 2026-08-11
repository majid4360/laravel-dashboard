<?php

namespace App\Livewire\Admin;

use App\Models\Post;
use Livewire\Component;
use Livewire\WithPagination;

class PostList extends Component
{
    use WithPagination;

    public string $search = '';
    public $confirmDelete = null;
    public array $selected = [];
    public bool $selectAll = false;

    protected $queryString = ['search'];

    public function confirmDeletePost(int $id): void
    {
        $this->confirmDelete = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmDelete = null;
    }

    public function delete(int $id): void
    {
        $post = Post::findOrFail($id);
        $post->delete();
        $this->confirmDelete = null;
        $this->selected = array_values(array_filter($this->selected, fn($v) => $v !== $id));
        session()->flash('message', "Post '{$post->title}' deleted.");
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selected = Post::where('title', 'like', '%' . $this->search . '%')
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->toArray();
        } else {
            $this->selected = [];
        }
    }

    public function bulkDelete(): void
    {
        $count = count($this->selected);
        Post::whereIn('id', $this->selected)->delete();
        $this->selected = [];
        session()->flash('message', "{$count} post(s) deleted.");
    }

    public function bulkPublish(): void
    {
        $count = count($this->selected);
        Post::whereIn('id', $this->selected)->where('status', '!=', 'published')->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
        $this->selected = [];
        session()->flash('message', "{$count} post(s) published.");
    }

    public function bulkDraft(): void
    {
        $count = count($this->selected);
        Post::whereIn('id', $this->selected)->update(['status' => 'draft']);
        $this->selected = [];
        session()->flash('message', "{$count} post(s) moved to draft.");
    }

    public function render()
    {
        $posts = Post::with('user')
            ->where('title', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(15);

        return view('livewire.admin.post-list', compact('posts'));
    }
}
