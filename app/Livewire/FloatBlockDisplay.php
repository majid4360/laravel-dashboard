<?php

namespace App\Livewire;

use App\Models\FloatBlock;
use Livewire\Component;

class FloatBlockDisplay extends Component
{
    public function render()
    {
        $blocks = FloatBlock::where('status', 'active')
            ->orderBy('sort_order')
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'description' => $b->description,
                    'image' => $b->image ? \Illuminate\Support\Facades\Storage::url($b->image) : null,
                    'link' => $b->link,
                    'group' => $b->group,
                    'show_on_desktop' => $b->show_on_desktop,
                    'show_on_mobile' => $b->show_on_mobile,
                ];
            });

        return view('livewire.float-block-display', compact('blocks'));
    }
}
