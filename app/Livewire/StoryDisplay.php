<?php

namespace App\Livewire;

use App\Models\Story;
use Livewire\Component;

class StoryDisplay extends Component
{
    public function render()
    {
        $stories = Story::where('status', 'active')
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'description' => $s->description,
                'image' => $s->image ? \Illuminate\Support\Facades\Storage::url($s->image) : null,
                'link' => $s->link,
                'show_on_desktop' => $s->show_on_desktop,
                'show_on_mobile' => $s->show_on_mobile,
            ]);

        return view('livewire.story-display', compact('stories'));
    }
}
