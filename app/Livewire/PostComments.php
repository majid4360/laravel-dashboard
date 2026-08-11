<?php

namespace App\Livewire;

use App\Models\PostComment;
use Livewire\Component;
use Livewire\WithPagination;

class PostComments extends Component
{
    use WithPagination;

    public int $postId;
    public string $name = '';
    public string $comment = '';
    public ?string $successMessage = null;

    public function mount(int $postId): void
    {
        $this->postId = $postId;
        if (auth()->check()) {
            $this->name = auth()->user()->name;
        }
    }

    public function submit(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'comment' => 'required|string|min:3|max:2000',
        ]);

        PostComment::create([
            'post_id' => $this->postId,
            'user_id' => auth()->id(),
            'name' => $this->name,
            'comment' => $this->comment,
            'approved' => true,
        ]);

        $this->comment = '';
        $this->successMessage = 'Thanks! Your comment has been posted.';
        $this->resetPage();
    }

    public function render()
    {
        $comments = PostComment::with('user')
            ->where('post_id', $this->postId)
            ->where('approved', true)
            ->orderByDesc('created_at')
            ->paginate(10, pageName: 'commentsPage');

        return view('livewire.post-comments', [
            'comments' => $comments,
            'total' => $comments->total(),
        ]);
    }
}
