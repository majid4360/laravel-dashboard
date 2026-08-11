<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use App\Models\Popup;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PopupManager extends Component
{
    use WithFileUploads, WithPagination;

    public ?Popup $editing = null;
    public ?Popup $previewPopup = null;
    public string $name = '';
    public string $description = '';
    public string $button_text = '';
    public string $button_url = '';
    public ?string $image = null;
    public $upload = null;
    public string $style = 'information';
    public string $status = 'active';
    public string $trigger_type = 'on_load';
    public int $trigger_delay = 0;
    public ?string $scroll_direction = 'down';
    public int $scroll_percent = 50;
    public int $session_time = 0;
    public int $display_limit = 0;

    // image picker
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $pickerPage = 1;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:5000',
        'button_text' => 'nullable|string|max:255',
        'button_url' => 'nullable|string|max:500',
        'style' => 'required|in:advertisement,empty,information,exit_website,contact_form',
        'status' => 'required|in:active,inactive',
        'trigger_type' => 'required|in:on_load,on_scroll,on_exit,after_time',
        'trigger_delay' => 'required|integer|min:0|max:3600',
        'scroll_direction' => 'nullable|in:up,down',
        'scroll_percent' => 'required|integer|min:0|max:100',
        'session_time' => 'required|integer|min:0|max:1440',
        'display_limit' => 'required|integer|min:0',
    ];

    public function createNew(): void
    {
        $this->cancel();
        $this->editing = new Popup();
    }

    public function edit(int $id): void
    {
        $this->editing = Popup::findOrFail($id);
        $this->name = $this->editing->name;
        $this->description = $this->editing->description ?? '';
        $this->button_text = $this->editing->button_text ?? '';
        $this->button_url = $this->editing->button_url ?? '';
        $this->image = $this->editing->image;
        $this->style = $this->editing->style;
        $this->status = $this->editing->status;
        $this->trigger_type = $this->editing->trigger_type;
        $this->trigger_delay = $this->editing->trigger_delay;
        $this->scroll_direction = $this->editing->scroll_direction;
        $this->scroll_percent = $this->editing->scroll_percent;
        $this->session_time = $this->editing->session_time;
        $this->display_limit = $this->editing->display_limit;
    }

    public function preview(int $id): void
    {
        $this->previewPopup = Popup::findOrFail($id);
    }

    public function closePreview(): void
    {
        $this->previewPopup = null;
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->name = '';
        $this->description = '';
        $this->button_text = '';
        $this->button_url = '';
        $this->image = null;
        $this->upload = null;
        $this->style = 'information';
        $this->status = 'active';
        $this->trigger_type = 'on_load';
        $this->trigger_delay = 0;
        $this->scroll_direction = 'down';
        $this->scroll_percent = 50;
        $this->session_time = 0;
        $this->display_limit = 0;
    }

    public function save(): void
    {
        $this->validate();

        if ($this->upload) {
            $this->validate(['upload' => 'image|max:10240']);
            $manager = new ImageManager(new Driver());
            $hash = md5(uniqid());
            $img = $manager->decodePath($this->upload->getRealPath());
            $img->scaleDown(width: 800);
            $img->save(storage_path("app/public/popups/{$hash}.webp"));
            $this->image = "popups/{$hash}.webp";
            $this->upload = null;
        }

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'button_text' => $this->button_text,
            'button_url' => $this->button_url,
            'image' => $this->image,
            'style' => $this->style,
            'status' => $this->status,
            'trigger_type' => $this->trigger_type,
            'trigger_delay' => $this->trigger_delay,
            'scroll_direction' => $this->trigger_type === 'on_scroll' ? $this->scroll_direction : null,
            'scroll_percent' => $this->trigger_type === 'on_scroll' ? $this->scroll_percent : 50,
            'session_time' => $this->session_time,
            'display_limit' => $this->display_limit,
        ];

        if ($this->editing && $this->editing->exists) {
            $this->editing->update($data);
            session()->flash('message', 'Popup updated.');
        } else {
            Popup::create($data);
            session()->flash('message', 'Popup created.');
        }

        $this->cancel();
    }

    public function delete(int $id): void
    {
        Popup::findOrFail($id)->delete();
        session()->flash('message', 'Popup deleted.');
    }

    public function selectImage(string $path): void
    {
        $this->image = $path;
        $this->pickerTarget = null;
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:10240']);
        $manager = new ImageManager(new Driver());
        foreach ($this->pickerNewUploads as $upload) {
            $hash = md5(uniqid() . $upload->getClientOriginalName());
            $img = $manager->decodePath($upload->getRealPath());
            $img->save(storage_path("app/public/images/{$hash}.webp"));
            foreach (['small' => 150, 'medium' => 400, 'large' => 800] as $label => $maxDim) {
                $r = $manager->decodePath($upload->getRealPath());
                $r->scaleDown(width: $maxDim, height: $maxDim);
                $r->save(storage_path("app/public/images/{$hash}_{$label}.webp"));
            }
            Image::create([
                'original_name' => $upload->getClientOriginalName(),
                'filename' => "{$hash}.webp",
                'path' => "images/{$hash}.webp",
                'size' => $upload->getSize(),
                'mime_type' => 'image/webp',
                'user_id' => auth()->id(),
            ]);
            $this->selectImage("images/{$hash}.webp");
        }
        $this->pickerNewUploads = [];
    }

    public function render()
    {
        $popups = Popup::latest()->paginate(10);
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.popup-manager', compact('popups', 'pickerImages'));
    }
}
