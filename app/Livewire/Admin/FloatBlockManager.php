<?php

namespace App\Livewire\Admin;

use App\Models\FloatBlock;
use App\Models\Image;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class FloatBlockManager extends Component
{
    use WithFileUploads, WithPagination;

    public ?FloatBlock $editing = null;
    public string $name = '';
    public string $description = '';
    public ?string $image = null;
    public ?string $icon = null;
    public $upload = null;
    public string $link = '';
    public string $group = 'main';
    public bool $show_on_desktop = true;
    public bool $show_on_mobile = true;
    public string $status = 'active';

    // image picker
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $pickerPage = 1;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:5000',
        'link' => 'nullable|string|max:500',
        'group' => 'required|string|max:100',
        'show_on_desktop' => 'boolean',
        'show_on_mobile' => 'boolean',
        'status' => 'required|in:active,inactive',
    ];

    public function createNew(): void
    {
        $this->cancel();
        $this->editing = new FloatBlock();
    }

    public function edit(int $id): void
    {
        $this->editing = FloatBlock::findOrFail($id);
        $this->name = $this->editing->name;
        $this->description = $this->editing->description ?? '';
        $this->image = $this->editing->image;
        $this->icon = $this->editing->icon;
        $this->link = $this->editing->link ?? '';
        $this->group = $this->editing->group;
        $this->show_on_desktop = $this->editing->show_on_desktop;
        $this->show_on_mobile = $this->editing->show_on_mobile;
        $this->status = $this->editing->status;
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->name = '';
        $this->description = '';
        $this->image = null;
        $this->icon = null;
        $this->upload = null;
        $this->link = '';
        $this->group = 'main';
        $this->show_on_desktop = true;
        $this->show_on_mobile = true;
        $this->status = 'active';
    }

    public function save(): void
    {
        $this->validate();

        if ($this->upload) {
            $this->validate(['upload' => 'image|max:51200']);
            $manager = new ImageManager(new Driver());
            $hash = md5(uniqid());
            $img = $manager->decodePath($this->upload->getRealPath());
            $img->scaleDown(width: 400);
            $img->save(storage_path("app/public/float-blocks/{$hash}.webp"));
            $this->image = "float-blocks/{$hash}.webp";
            $this->upload = null;
        }

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'image' => $this->image,
            'icon' => $this->icon,
            'link' => $this->link,
            'group' => $this->group,
            'show_on_desktop' => $this->show_on_desktop,
            'show_on_mobile' => $this->show_on_mobile,
            'status' => $this->status,
        ];

        if ($this->editing && $this->editing->exists) {
            $this->editing->update($data);
            session()->flash('message', 'Float block updated.');
        } else {
            $maxOrder = FloatBlock::max('sort_order') ?? 0;
            $data['sort_order'] = $maxOrder + 1;
            FloatBlock::create($data);
            session()->flash('message', 'Float block created.');
        }

        $this->cancel();
    }

    public function delete(int $id): void
    {
        FloatBlock::findOrFail($id)->delete();
        session()->flash('message', 'Float block deleted.');
    }

    public function moveUp(int $id): void
    {
        $block = FloatBlock::findOrFail($id);
        $prev = FloatBlock::where('sort_order', '<', $block->sort_order)->orderByDesc('sort_order')->first();
        if ($prev) {
            $tmp = $block->sort_order;
            $block->update(['sort_order' => $prev->sort_order]);
            $prev->update(['sort_order' => $tmp]);
        }
    }

    public function moveDown(int $id): void
    {
        $block = FloatBlock::findOrFail($id);
        $next = FloatBlock::where('sort_order', '>', $block->sort_order)->orderBy('sort_order')->first();
        if ($next) {
            $tmp = $block->sort_order;
            $block->update(['sort_order' => $next->sort_order]);
            $next->update(['sort_order' => $tmp]);
        }
    }

    public function selectImage(string $path): void
    {
        $this->image = $path;
        $this->upload = null;
        $this->pickerTarget = null;
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:51200']);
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
        $blocks = FloatBlock::latest()->paginate(15);
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.float-block-manager', compact('blocks', 'pickerImages'));
    }
}
