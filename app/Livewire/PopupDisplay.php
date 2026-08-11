<?php

namespace App\Livewire;

use App\Models\Popup;
use Livewire\Component;

class PopupDisplay extends Component
{
    public array $popups = [];

    public function mount(): void
    {
        $this->popups = Popup::where('status', 'active')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'button_text' => $p->button_text,
                'button_url' => $p->button_url,
                'image' => $p->image ? \Illuminate\Support\Facades\Storage::url($p->image) : null,
                'style' => $p->style,
                'trigger_type' => $p->trigger_type,
                'trigger_delay' => $p->trigger_delay,
                'scroll_direction' => $p->scroll_direction,
                'scroll_percent' => $p->scroll_percent,
                'session_time' => $p->session_time,
                'display_limit' => $p->display_limit,
            ])->toArray();
    }

    public function render()
    {
        return view('livewire.popup-display');
    }
}
